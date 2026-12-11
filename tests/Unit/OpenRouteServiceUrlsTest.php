<?php

namespace Tests\Unit;

use App\Services\OpenRouteService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenRouteServiceUrlsTest extends TestCase
{
    public function test_config_defaults_use_heigit_hosts(): void
    {
        $this->assertSame(
            'https://api.heigit.org/openrouteservice',
            config('openrouteservice.base_url')
        );
        $this->assertSame(
            'https://api.heigit.org/pelias/v1/search',
            config('openrouteservice.geocode_url')
        );
    }

    public function test_geocode_calls_pelias_on_heigit(): void
    {
        config([
            'openrouteservice.api_key' => 'test-key',
            'openrouteservice.base_url' => 'https://api.heigit.org/openrouteservice',
            'openrouteservice.geocode_url' => 'https://api.heigit.org/pelias/v1/search',
        ]);

        Http::fake([
            'api.heigit.org/pelias/v1/search*' => Http::response([
                'features' => [[
                    'geometry' => ['coordinates' => [24.1052, 56.9496]],
                ]],
            ], 200),
            'api.openrouteservice.org/*' => Http::response('gone', 410),
        ]);

        $service = new OpenRouteService();
        $coords = $service->geocode('Riga');

        $this->assertSame([24.1052, 56.9496], $coords);
        Http::assertSent(function ($request) {
            return str_starts_with($request->url(), 'https://api.heigit.org/pelias/v1/search');
        });
        Http::assertNotSent(function ($request) {
            return str_contains($request->url(), 'api.openrouteservice.org');
        });
    }

    public function test_directions_calls_openrouteservice_prefix_on_heigit(): void
    {
        config([
            'openrouteservice.api_key' => 'test-key',
            'openrouteservice.base_url' => 'https://api.heigit.org/openrouteservice',
            'openrouteservice.geocode_url' => 'https://api.heigit.org/pelias/v1/search',
            'openrouteservice.profile' => 'driving-car',
        ]);

        Http::fake([
            'api.heigit.org/openrouteservice/v2/directions/*' => Http::response([
                'routes' => [[
                    'summary' => ['distance' => 123450, 'duration' => 7200],
                ]],
            ], 200),
            'api.openrouteservice.org/*' => Http::response('gone', 410),
        ]);

        $service = new OpenRouteService();
        $summary = $service->getRouteSummary([
            [24.1052, 56.9496],
            [24.7536, 59.4370],
        ]);

        $this->assertSame(123.45, $summary['distance_km']);
        $this->assertSame(120.0, $summary['duration_minutes']);
        Http::assertSent(function ($request) {
            return str_starts_with(
                $request->url(),
                'https://api.heigit.org/openrouteservice/v2/directions/driving-car'
            );
        });
    }
}
