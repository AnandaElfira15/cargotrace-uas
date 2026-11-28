<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Current weather at a shipment location (Open-Meteo).
 * Informational only: it is NOT used as evidence/prediction for delays.
 */
class WeatherService
{
    private const CODES = [
        0 => 'Clear sky', 1 => 'Mainly clear', 2 => 'Partly cloudy', 3 => 'Overcast', 45 => 'Fog', 48 => 'Rime fog',
        51 => 'Light drizzle', 53 => 'Drizzle', 55 => 'Dense drizzle', 61 => 'Light rain', 63 => 'Rain', 65 => 'Heavy rain',
        71 => 'Light snow', 73 => 'Snow', 75 => 'Heavy snow', 80 => 'Rain showers', 81 => 'Rain showers', 82 => 'Violent showers',
        95 => 'Thunderstorm', 96 => 'Thunderstorm, hail', 99 => 'Thunderstorm, heavy hail',
    ];

    /** @return array{ok: bool, data: ?array, error: ?string} */
    public function current(float $lat, float $lng): array
    {
        $key = 'wx:'.round($lat, 2).':'.round($lng, 2);

        if ($cached = Cache::get($key)) {
            return $cached;
        }

        try {
            $response = Http::timeout(config('services.weather.timeout'))->acceptJson()->get(config('services.weather.url'), [
                'latitude' => $lat, 'longitude' => $lng,
                'current' => 'temperature_2m,wind_speed_10m,weather_code',
            ]);

            if ($response->failed()) {
                return ['ok' => false, 'data' => null, 'error' => 'Weather service returned an error ('.$response->status().').'];
            }

            $c = $response->json('current');
            if (! is_array($c) || ! isset($c['temperature_2m'])) {
                return ['ok' => true, 'data' => null, 'error' => 'No weather data available for this location.'];
            }

            $result = ['ok' => true, 'data' => [
                'temperature_c' => $c['temperature_2m'],
                'wind_kmh' => $c['wind_speed_10m'] ?? null,
                'condition' => self::CODES[$c['weather_code'] ?? -1] ?? 'Unknown',
                'time' => $c['time'] ?? null,
            ], 'error' => null];

            Cache::put($key, $result, 600);

            return $result;
        } catch (Throwable $e) {
            report($e);

            return ['ok' => false, 'data' => null, 'error' => 'Weather service is unavailable right now.'];
        }
    }
}
