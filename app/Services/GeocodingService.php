<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Geocoding via Open-Meteo (Laravel HTTP Client). Handles timeout, error responses and empty data. */
class GeocodingService
{
    /** @return array{ok: bool, results: array<int, array>, error: ?string} */
    public function search(string $query): array
    {
        $query = trim($query);
        if (mb_strlen($query) < 2) {
            return ['ok' => true, 'results' => [], 'error' => null];
        }

        $key = 'geo:'.md5(mb_strtolower($query));
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $result = (function () use ($query) {
            try {
                $response = Http::timeout(config('services.geocoding.timeout'))
                    ->acceptJson()
                    ->get(config('services.geocoding.url'), ['name' => $query, 'count' => 5, 'language' => 'en']);

                if ($response->failed()) {
                    return ['ok' => false, 'results' => [], 'error' => 'Geocoding service returned an error ('.$response->status().').'];
                }

                $results = collect($response->json('results') ?? [])->map(fn ($r) => [
                    'name' => $r['name'] ?? '',
                    'country' => $r['country'] ?? '',
                    'region' => $r['admin1'] ?? '',
                    'latitude' => $r['latitude'] ?? null,
                    'longitude' => $r['longitude'] ?? null,
                ])->filter(fn ($r) => $r['latitude'] !== null && $r['longitude'] !== null)->values()->all();

                return ['ok' => true, 'results' => $results, 'error' => null];
            } catch (Throwable $e) {
                report($e);

                return ['ok' => false, 'results' => [], 'error' => 'Geocoding service is unavailable. Enter coordinates manually.'];
            }
        })();

        if ($result['ok']) { // never cache failures
            Cache::put($key, $result, 3600);
        }

        return $result;
    }
}
