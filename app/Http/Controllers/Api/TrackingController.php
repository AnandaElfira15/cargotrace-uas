<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;

class TrackingController extends Controller
{
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        return TrackingEventResource::collection($shipment->trackingEvents()->get());
    }

    public function store(TrackingEventRequest $request, Shipment $shipment, TrackingService $service): JsonResponse
    {
        $event = $service->addEvent($shipment, $request->validated(), $request->user());

        return (new TrackingEventResource($event))->response()->setStatusCode(201);
    }
}
