<?php

return [
    'api_key' => env('OPENROUTESERVICE_API_KEY', ''),
    // Directions/matrix/etc.: api.openrouteservice.org → 410 Gone; use HeiGIT host + /openrouteservice prefix
    'base_url' => env('OPENROUTESERVICE_BASE_URL', 'https://api.heigit.org/openrouteservice'),
    // Geocode moved off /geocode/search → Pelias on HeiGIT
    'geocode_url' => env('OPENROUTESERVICE_GEOCODE_URL', 'https://api.heigit.org/pelias/v1/search'),
    'timeout' => (int) env('OPENROUTESERVICE_TIMEOUT', 15),
    // driving-hgv = грузовики: ограничения по скорости (напр. автобаны 85 km/h), запреты для HGV, габариты
    'profile' => env('OPENROUTESERVICE_DIRECTIONS_PROFILE', 'driving-hgv'),
];
