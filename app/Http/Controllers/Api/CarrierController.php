<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;

class CarrierController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Carrier::orderBy('name')->paginate(25));
    }

    public function store(CarrierRequest $request, AuditService $audit): JsonResponse
    {
        $carrier = Carrier::create(['is_active' => $request->boolean('is_active', true)] + $request->validated() + ['transport_mode' => 'SEA']);
        $carrier->refresh();
        $audit->log($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return response()->json($carrier, 201);
    }
}
