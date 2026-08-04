<?php

namespace App\Services\Location;

use Illuminate\Support\Facades\Http;

/**
 * Пример реализации LocationApiInterface для внешнего API.
 * Чтобы задействовать: в AppServiceProvider замените биндинг:
 *   $this->app->bind(LocationApiInterface::class, ExampleLocationApi::class);
 *
 * Либо скопируйте этот класс, переименуйте и подставьте свои URL/ключи.
 */
class ExampleLocationApi implements LocationApiInterface
{
    protected string $baseUrl = 'https://api.example.com/v1';

    public function fetchCountries(): array
    {
        // Пример: GET /countries → [ ['iso' => 'LV', 'name' => 'Latvia', 'phone_code' => '+371'], ... ]
        // $response = Http::timeout(5)->get("{$this->baseUrl}/countries");
        // if (!$response->successful()) {
        //     return [];
        // }
        // return $response->json('data', []);
        return [];
    }

    public function fetchCitiesByCountryIso(string $iso): array
    {
        // Пример: GET /countries/{iso}/cities → [ ['name' => 'Rīga'], ['name' => 'Daugavpils'], ... ]
        // $response = Http::timeout(5)->get("{$this->baseUrl}/countries/" . strtoupper($iso) . "/cities");
        // if (!$response->successful()) {
        //     return [];
        // }
        // return array_map(fn ($c) => ['name' => $c['name'] ?? ''], $response->json('data', []));
        return [];
    }

    public function fetchRegionsByCountryIso(string $iso): array
    {
        // Пример: GET /countries/{iso}/regions → [ ['name' => 'Moscow Oblast', 'code' => 'MOS'], ... ]
        // $response = Http::timeout(5)->get("{$this->baseUrl}/countries/" . strtoupper($iso) . "/regions");
        // if (!$response->successful()) return [];
        // return $response->json('data', []);
        return [];
    }
}
