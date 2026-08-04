<?php

use App\Services\Location\LocationRepository;
use Illuminate\Support\Facades\File;

/**
 * ============================================================================
 * 🌍 LOCATION HELPER (v3.0 — API + config fallback)
 * Источник: кэш → API (LocationApiInterface) → config/countries, config/cities.
 * Внутренние id (country_id, city_id) задаются конфигом; API только обновляет названия.
 * ============================================================================
 */


/**
 * 🏳️ Получить название страны по ID
 */
if (!function_exists('getCountryById')) {
    function getCountryById(?int $id): ?string
    {
        return app(LocationRepository::class)->getCountryById($id);
    }
}


/**
 * 🏴‍☠️ Получить данные страны по ISO
 */
if (!function_exists('getCountryByIso')) {
    function getCountryByIso(?string $iso): ?array
    {
        return app(LocationRepository::class)->getCountryByIso($iso);
    }
}


/**
 * 🏙 Получить список городов по ISO (кэш → API → config/cities/{iso}.php)
 */
if (!function_exists('getCitiesByIso')) {
    function getCitiesByIso(?string $iso): array
    {
        return app(LocationRepository::class)->getCitiesByIso($iso);
    }
}

/**
 * Список стран для форм/селектов: id => [name, iso, phone_code] (кэш → API → config).
 */
if (!function_exists('getCountries')) {
    function getCountries(): array
    {
        return app(LocationRepository::class)->getCountries();
    }
}


/**
 * 🏢 Получить компанию по ID
 */
if (!function_exists('getCompanyById')) {
    function getCompanyById(?int $id): ?string
    {
        if (!$id) return null;

        $companies = config('companies');
        $company = $companies[$id] ?? null;

        if (!$company) return '—';

        $name = $company['name'] ?? '—';
        $city = $company['city'] ?? '';
        $country = $company['country'] ?? '';

        return trim("$name ($city, $country)");
    }
}


/**
 * 🇺🇳 Получить ISO страны по ID
 */
if (!function_exists('getCountryIsoById')) {
    function getCountryIsoById(?int $id): ?string
    {
        return app(LocationRepository::class)->getCountryIsoById($id);
    }
}


/**
 * 🗺 Получить города по ID страны
 */
if (!function_exists('getCitiesByCountryId')) {
    function getCitiesByCountryId(?int $countryId): array
    {
        return app(LocationRepository::class)->getCitiesByCountryId($countryId);
    }
}


/**
 * 🏡 Получить название города по ID страны и ID города
 */
if (!function_exists('getCityNameByCountryId')) {
    function getCityNameByCountryId(?int $countryId, int|string|null $cityId): ?string
    {
        return app(LocationRepository::class)->getCityNameByCountryId($countryId, $cityId);
    }
}


/**
 * Регионы по ID страны (область, волость и т.д.): id => ['name', 'code'].
 */
if (!function_exists('getRegionsByCountryId')) {
    function getRegionsByCountryId(?int $countryId): array
    {
        return app(LocationRepository::class)->getRegionsByCountryId($countryId);
    }
}

/**
 * Название региона по id.
 */
if (!function_exists('getRegionNameById')) {
    function getRegionNameById(?int $regionId): ?string
    {
        return app(LocationRepository::class)->getRegionNameById($regionId);
    }
}

/**
 * 🔍 Получить название города по ID (универсально). При указании countryId — быстрый путь через репозиторий; иначе поиск по config/cities (fallback).
 */
if (!function_exists('getCityById')) {
    function getCityById(?int $cityId, ?int $countryId = null): string
    {
        if (!$cityId) return '—';

        if ($countryId) {
            $name = app(LocationRepository::class)->getCityNameByCountryId($countryId, $cityId);
            return $name ?? '—';
        }

        foreach (File::glob(config_path('cities/*.php')) as $path) {
            $cities = include $path;
            if (!is_array($cities)) continue;
            if (!empty($cities[$cityId]['name'])) {
                return (string) $cities[$cityId]['name'];
            }
        }

        return '—';
    }
}
