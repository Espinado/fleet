<?php

namespace App\Services\Location;

/**
 * API «заглушка»: не обращается к внешнему сервису.
 * Репозиторий всегда использует fallback на конфиг.
 */
class NullLocationApi implements LocationApiInterface
{
    public function fetchCountries(): array
    {
        return [];
    }

    public function fetchCitiesByCountryIso(string $iso): array
    {
        return [];
    }

    public function fetchRegionsByCountryIso(string $iso): array
    {
        return [];
    }
}
