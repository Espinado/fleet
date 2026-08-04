<?php

namespace App\Services\Location;

/**
 * Контракт для внешнего API стран и городов.
 * При ошибке или недоступности репозиторий использует конфиг (config/countries, config/cities).
 */
interface LocationApiInterface
{
    /**
     * Список стран: массив записей с ключами 'iso', 'name', при необходимости 'phone_code'.
     * ISO — основной ключ для сопоставления с внутренним country_id из config.
     *
     * @return array<int, array{iso: string, name: string, phone_code?: string}>
     */
    public function fetchCountries(): array;

    /**
     * Список городов по ISO страны.
     * Обязательно 'name'; при наличии дублей по названию в разных регионах — 'region' или 'region_code'.
     *
     * @return array<int, array{name: string, region?: string, region_code?: string}>
     */
    public function fetchCitiesByCountryIso(string $iso): array;

    /**
     * Список регионов (область, волость и т.д.) по ISO страны.
     *
     * @return array<int, array{name: string, code?: string}>
     */
    public function fetchRegionsByCountryIso(string $iso): array;
}
