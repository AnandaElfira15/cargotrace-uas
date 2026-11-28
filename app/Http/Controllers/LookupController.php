<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use App\Services\GeocodingService;
use App\Services\WeatherService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** JSON helpers for the UI: geocoding (location form) and weather (shipment page). */
class LookupController extends Controller
{
    public function geocode(Request $request, GeocodingService $geo): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);
        $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);

        return response()->json($geo->search($request->query('q')));
    }

    public function weather(Shipment $shipment, WeatherService $weather): JsonResponse
    {
        $this->authorize('view', $shipment);

        $event = $shipment->currentLocationEvent();
        if (! $event) {
            return response()->json(['ok' => true, 'data' => null, 'error' => 'No location with coordinates yet.', 'place' => null]);
        }

        return response()->json($weather->current($event->latitude, $event->longitude) + ['place' => $event->location_name]);
    }
}
