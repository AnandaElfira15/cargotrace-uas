<?php

return [
    // External integrations. Secrets belong in .env, never in the repository.
    'geocoding' => [
        'url' => env('GEOCODING_API_URL', 'https://geocoding-api.open-meteo.com/v1/search'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],
    'weather' => [
        'url' => env('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast'),
        'timeout' => (int) env('EXTERNAL_API_TIMEOUT', 5),
    ],
];
