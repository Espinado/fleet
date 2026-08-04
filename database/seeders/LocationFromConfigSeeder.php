<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * One-time seed: copy countries and cities from config to DB.
 * Run: php artisan db:seed --class=LocationFromConfigSeeder
 * Idempotent: safe to run multiple times.
 */
class LocationFromConfigSeeder extends Seeder
{
    public function run(): void
    {
        $countries = config('countries', []);
        if (empty($countries)) {
            $this->command->warn('Config countries is empty. Skip.');
            return;
        }

        foreach ($countries as $id => $row) {
            $cfg = is_array($row) ? $row : ['name' => (string) $row, 'iso' => '', 'phone_code' => ''];
            Country::updateOrInsert(
                ['id' => (int) $id],
                [
                    'name'       => $cfg['name'] ?? '—',
                    'iso'        => strtoupper(trim($cfg['iso'] ?? '')),
                    'phone_code' => $cfg['phone_code'] ?? null,
                    'updated_at' => now(),
                ]
            );
        }
        $this->command->info('Countries: ' . count($countries) . ' synced.');

        $isoToId = [];
        foreach ($countries as $id => $row) {
            $cfg = is_array($row) ? $row : [];
            if (!empty($cfg['iso'])) {
                $isoToId[strtolower(trim($cfg['iso']))] = (int) $id;
            }
        }

        $totalCities = 0;
        foreach ($isoToId as $iso => $countryId) {
            $path = config_path("cities/{$iso}.php");
            if (!is_file($path)) {
                continue;
            }
            $cities = include $path;
            if (!is_array($cities)) {
                continue;
            }
            foreach ($cities as $localId => $cityRow) {
                $name = is_array($cityRow) ? ($cityRow['name'] ?? '') : (string) $cityRow;
                if ($name === '') {
                    continue;
                }
                City::updateOrInsert(
                    [
                        'country_id' => $countryId,
                        'local_id'   => (int) $localId,
                    ],
                    [
                        'name'       => $name,
                        'region_id'  => null,
                        'updated_at' => now(),
                    ]
                );
                $totalCities++;
            }
        }
        $this->command->info('Cities: ' . $totalCities . ' synced.');
    }
}
