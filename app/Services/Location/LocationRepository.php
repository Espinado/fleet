<?php

namespace App\Services\Location;

use App\Models\City;
use App\Models\Country;
use App\Models\Region;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Единая точка доступа к странам и городам.
 * Вариант 2: БД — источник правды, кэш → БД → fallback на config (если БД пуста).
 */
class LocationRepository
{
    public function __construct(
        protected LocationApiInterface $api,
        protected Cache $cache
    ) {}

    protected function cacheTtl(): int
    {
        return config('location.cache_ttl', 86400 * 7);
    }

    protected function cacheKey(string $key): string
    {
        return config('location.cache_prefix', 'location.') . $key;
    }

    /**
     * Список стран: id => [name, iso, phone_code].
     * Кэш → БД; если БД пуста — fallback на config.
     */
    public function getCountries(): array
    {
        $key = $this->cacheKey('countries');

        return $this->cache->remember($key, $this->cacheTtl(), function () {
            if (Schema::hasTable('countries')) {
                $fromDb = Country::orderBy('id')->get();
                if ($fromDb->isNotEmpty()) {
                    return $fromDb->keyBy('id')->map(fn (Country $c) => [
                        'name'       => $c->name,
                        'iso'        => strtoupper($c->iso ?? ''),
                        'phone_code' => $c->phone_code,
                    ])->toArray();
                }
            }

            $config = config('countries', []);
            return $this->normalizeCountriesFromConfig($config);
        });
    }

    protected function normalizeCountriesFromConfig(array $config): array
    {
        $result = [];
        foreach ($config as $id => $row) {
            $cfg = is_array($row) ? $row : ['name' => (string) $row, 'iso' => '', 'phone_code' => ''];
            $result[(int) $id] = [
                'name'       => $cfg['name'] ?? '—',
                'iso'        => strtoupper(trim($cfg['iso'] ?? '')),
                'phone_code' => $cfg['phone_code'] ?? null,
            ];
        }
        return $result;
    }

    /** Название страны по id. БД/кэш, fallback config. */
    public function getCountryById(?int $id): ?string
    {
        if (!$id) {
            return null;
        }
        $countries = $this->getCountries();
        if (isset($countries[$id]['name'])) {
            return $countries[$id]['name'];
        }
        $cfg = config("countries.$id");
        return is_array($cfg) ? ($cfg['name'] ?? '—') : (is_string($cfg) ? $cfg : '—');
    }

    /** ISO страны по id. */
    public function getCountryIsoById(?int $id): ?string
    {
        if (!$id) {
            return null;
        }
        $countries = $this->getCountries();
        if (isset($countries[$id]['iso']) && $countries[$id]['iso'] !== '') {
            return strtoupper($countries[$id]['iso']);
        }
        $cfg = config("countries.$id");
        return (is_array($cfg) && !empty($cfg['iso'])) ? strtoupper($cfg['iso']) : null;
    }

    /** country_id по ISO. Сначала БД, затем config. */
    public function getCountryIdByIso(?string $iso): ?int
    {
        if ($iso === null || $iso === '') {
            return null;
        }
        $iso = strtoupper(trim($iso));
        if (Schema::hasTable('countries')) {
            $id = Country::where('iso', $iso)->value('id');
            if ($id !== null) {
                return (int) $id;
            }
        }
        foreach (config('countries', []) as $id => $row) {
            $c = is_array($row) ? $row : [];
            if (strtoupper(trim($c['iso'] ?? '')) === $iso) {
                return (int) $id;
            }
        }
        return null;
    }

    /** Данные страны по ISO (массив name, iso, phone_code). */
    public function getCountryByIso(?string $iso): ?array
    {
        if (!$iso) {
            return null;
        }
        $id = $this->getCountryIdByIso($iso);
        if ($id === null) {
            return null;
        }
        $countries = $this->getCountries();
        return $countries[$id] ?? null;
    }

    /**
     * Города по country_id: local_id => ['name' => ..., 'region_name' => ..., 'display_name' => ...].
     * Кэш → БД; если БД пуста — сначала регионы (API при необходимости), затем города из API → fallback config.
     */
    public function getCitiesByCountryId(?int $countryId): array
    {
        if ($countryId === null) {
            return [];
        }

        $key = $this->cacheKey("cities.{$countryId}");

        return $this->cache->remember($key, $this->cacheTtl(), function () use ($countryId) {
            if (Schema::hasTable('cities')) {
                $fromDb = City::with('region')
                    ->where('country_id', $countryId)
                    ->orderBy('region_id')
                    ->orderBy('local_id')
                    ->get();
                if ($fromDb->isNotEmpty()) {
                    return $fromDb->keyBy('local_id')->map(fn (City $c) => $this->cityToArray($c))->toArray();
                }
            }

            $iso = $this->getCountryIsoForId($countryId);
            if ($iso) {
                try {
                    $this->getRegionsByCountryId($countryId);
                    $fromApi = $this->api->fetchCitiesByCountryIso($iso);
                    if (!empty($fromApi)) {
                        $this->insertCitiesFromApi($countryId, $fromApi);
                        $fromDb = City::with('region')
                            ->where('country_id', $countryId)
                            ->orderBy('region_id')
                            ->orderBy('local_id')
                            ->get();
                        return $fromDb->keyBy('local_id')->map(fn (City $c) => $this->cityToArray($c))->toArray();
                    }
                } catch (\Throwable $e) {
                    Log::warning('Location API (cities) failed', ['country_id' => $countryId, 'message' => $e->getMessage()]);
                }
            }

            return $this->getCitiesFromConfigByCountryId($countryId);
        });
    }

    /** ISO страны по внутреннему id (БД или config). */
    protected function getCountryIsoForId(int $countryId): ?string
    {
        $iso = $this->getCountryIsoById($countryId);
        if ($iso) {
            return $iso;
        }
        $cfg = config("countries.{$countryId}");
        return (is_array($cfg) && !empty($cfg['iso'])) ? strtoupper(trim($cfg['iso'])) : null;
    }

    /**
     * Записать города из API в БД. Регионы уже должны быть загружены (getRegionsByCountryId до вызова).
     * Одинаковые названия в разных регионах — отдельные строки (разные local_id).
     */
    protected function insertCitiesFromApi(int $countryId, array $fromApi): void
    {
        if (!Schema::hasTable('cities')) {
            return;
        }
        $nextLocalId = (int) City::where('country_id', $countryId)->max('local_id') + 1;

        foreach ($fromApi as $row) {
            $name = trim(is_array($row) ? ($row['name'] ?? '') : (string) $row);
            if ($name === '') {
                continue;
            }
            $regionId = $this->resolveRegionIdFromCityRow($countryId, $row);
            $exists = City::where('country_id', $countryId)
                ->where('name', $name)
                ->where('region_id', $regionId)
                ->exists();
            if (!$exists) {
                City::create([
                    'country_id' => $countryId,
                    'local_id'   => $nextLocalId,
                    'region_id'  => $regionId,
                    'name'       => $name,
                ]);
                $nextLocalId++;
            }
        }
    }

    /** Найти или создать регион по полям города из API; вернуть region_id или null. */
    protected function resolveRegionIdFromCityRow(int $countryId, array $row): ?int
    {
        $regionName = trim($row['region'] ?? $row['region_name'] ?? '');
        $regionCode = trim($row['region_code'] ?? '');
        if ($regionName === '' && $regionCode === '') {
            return null;
        }
        $region = Region::where('country_id', $countryId)
            ->where(function ($q) use ($regionName, $regionCode) {
                if ($regionName !== '') {
                    $q->where('name', $regionName);
                }
                if ($regionCode !== '') {
                    $q->orWhere('code', $regionCode);
                }
            })
            ->first();
        if ($region) {
            return (int) $region->id;
        }
        $new = Region::create([
            'country_id' => $countryId,
            'name'       => $regionName ?: $regionCode,
            'code'       => $regionCode ?: null,
        ]);
        return (int) $new->id;
    }

    /** Один город (модель) в массив с display_name для селектов. */
    protected function cityToArray(City $c): array
    {
        $regionName = $c->region?->name;
        $displayName = $regionName ? "{$c->name} ({$regionName})" : $c->name;
        return [
            'name'         => $c->name,
            'region_name'  => $regionName,
            'display_name' => $displayName,
        ];
    }

    /** Города из config по country_id (чтение config/cities/{iso}.php). */
    protected function getCitiesFromConfigByCountryId(int $countryId): array
    {
        $country = config("countries.$countryId");
        if (!$country || empty($country['iso'])) {
            return [];
        }
        $raw = $this->getCitiesByIsoFromConfig($country['iso']);
        $out = [];
        foreach ($raw as $localId => $row) {
            $name = is_array($row) ? ($row['name'] ?? '') : (string) $row;
            $out[(int) $localId] = ['name' => $name, 'region_name' => null, 'display_name' => $name];
        }
        return $out;
    }

    protected function getCitiesByIsoFromConfig(string $iso): array
    {
        $iso = strtolower(trim($iso));
        $path = config_path("cities/{$iso}.php");
        if (!is_file($path)) {
            return [];
        }
        $cities = include $path;
        return is_array($cities) ? $cities : [];
    }

    /** Название города по country_id и city_id (local_id). При наличии региона — «Город (Регион)». */
    public function getCityNameByCountryId(?int $countryId, int|string|null $cityId): ?string
    {
        if (!$countryId || $cityId === null || $cityId === '') {
            return null;
        }
        $localId = is_numeric($cityId) ? (int) $cityId : (int) $cityId;
        if (Schema::hasTable('cities')) {
            $city = City::with('region')->where('country_id', $countryId)->where('local_id', $localId)->first();
            if ($city) {
                return $city->region_id
                    ? "{$city->name} ({$city->region->name})"
                    : $city->name;
            }
        }
        $cities = $this->getCitiesByCountryId($countryId);
        if (isset($cities[$localId]['name'])) {
            $name = $cities[$localId]['name'];
            $regionName = $cities[$localId]['region_name'] ?? null;
            return $regionName ? "{$name} ({$regionName})" : $name;
        }
        $configCities = $this->getCitiesFromConfigByCountryId($countryId);
        return $configCities[$localId]['name'] ?? '—';
    }

    /**
     * Список городов по ISO страны (для обратной совместимости).
     * Внутри: country_id из config по ISO → getCitiesByCountryId.
     */
    public function getCitiesByIso(?string $iso): array
    {
        if (!$iso) {
            return [];
        }
        $countryId = $this->getCountryIdByIso($iso);
        if ($countryId === null) {
            return $this->getCitiesByIsoFromConfig($iso);
        }
        return $this->getCitiesByCountryId($countryId);
    }

    /**
     * Регионы по внутреннему country_id: id => ['name' => ..., 'code' => ...].
     * Кэш → БД (regions) → при пустой БД запрос API и сохранение в БД.
     */
    public function getRegionsByCountryId(?int $countryId): array
    {
        if ($countryId === null) {
            return [];
        }

        $key = $this->cacheKey("regions.{$countryId}");

        return $this->cache->remember($key, $this->cacheTtl(), function () use ($countryId) {
            $fromDb = Region::where('country_id', $countryId)
                ->orderBy('name')
                ->get()
                ->keyBy('id')
                ->map(fn (Region $r) => ['name' => $r->name, 'code' => $r->code])
                ->toArray();

            if (!empty($fromDb)) {
                return $fromDb;
            }

            $configCountries = config('countries', []);
            $countryRow = $configCountries[$countryId] ?? null;
            $iso = $countryRow && !empty($countryRow['iso']) ? strtoupper(trim($countryRow['iso'])) : null;

            if (!$iso) {
                return [];
            }

            try {
                $fromApi = $this->api->fetchRegionsByCountryIso($iso);
            } catch (\Throwable $e) {
                Log::warning('Location API (regions) failed', ['iso' => $iso, 'message' => $e->getMessage()]);
                return [];
            }

            if (empty($fromApi)) {
                return [];
            }

            foreach ($fromApi as $row) {
                $name = trim(is_array($row) ? ($row['name'] ?? '') : (string) $row);
                if ($name === '') {
                    continue;
                }
                $exists = Region::where('country_id', $countryId)->where('name', $name)->exists();
                if (!$exists) {
                    Region::create([
                        'country_id' => $countryId,
                        'name'       => $name,
                        'code'       => $row['code'] ?? null,
                    ]);
                }
            }

            return Region::where('country_id', $countryId)
                ->orderBy('name')
                ->get()
                ->keyBy('id')
                ->map(fn (Region $r) => ['name' => $r->name, 'code' => $r->code])
                ->toArray();
        });
    }

    /** Название региона по id. */
    public function getRegionNameById(?int $regionId): ?string
    {
        if (!$regionId) {
            return null;
        }
        $region = Region::find($regionId);
        return $region?->name;
    }
}
