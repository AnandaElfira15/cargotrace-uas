<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ShipmentRequest;
use App\Http\Resources\ShipmentResource;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $service) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Shipment::class);
        $request->validate(['per_page' => ['nullable', 'integer', 'between:1,100']]);

        $shipments = Shipment::query()->visibleTo($request->user())
            ->with(['carrier', 'origin', 'destination', 'customer'])
            ->filter($request->all())
            ->paginate((int) $request->query('per_page', 15))->withQueryString();

        return ShipmentResource::collection($shipments);
    }

    public function store(ShipmentRequest $request): JsonResponse
    {
        $shipment = $this->service->create($request->payload(), $request->user());

        return (new ShipmentResource($shipment->load(['carrier', 'origin', 'destination', 'customer', 'items'])))->response()->setStatusCode(201);
    }

    public function show(Shipment $shipment): ShipmentResource
    {
        $this->authorize('view', $shipment);

        return new ShipmentResource($shipment->load(['carrier', 'origin', 'destination', 'customer', 'items']));
    }

    public function update(ShipmentRequest $request, Shipment $shipment): ShipmentResource
    {
        $shipment = $this->service->update($shipment, $request->payload(), $request->user());

        return new ShipmentResource($shipment->load(['carrier', 'origin', 'destination', 'customer', 'items']));
    }

    public function destroy(Request $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('delete', $shipment);
        $this->service->delete($shipment, $request->user());

        return response()->json(['message' => 'Shipment deleted.']);
    }
}
