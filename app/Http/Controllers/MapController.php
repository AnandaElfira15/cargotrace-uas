<?php

namespace App\Http\Controllers;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MapController extends Controller
{
    public function index()
    {
        return view('map');
    }

    public function data(Request $request, ShipmentService $service): JsonResponse
    {
        $shipments = Shipment::query()->visibleTo($request->user())
            ->whereNotIn('status', [ShipmentStatus::Cancelled->value])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('scenario_group'), fn ($q, $v) => $q->where('scenario_group', $v))
            ->with(['origin', 'destination'])->orderByDesc('id')->limit(40)->get();

        return response()->json($shipments->map(fn ($s) => $service->mapPayload($s))->values());
    }
}
