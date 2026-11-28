<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExceptionRequest;
use App\Http\Requests\ExceptionUpdateRequest;
use App\Http\Resources\ExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;

class ExceptionController extends Controller
{
    public function index(Shipment $shipment)
    {
        $this->authorize('view', $shipment);

        return ExceptionResource::collection($shipment->exceptions()->orderByDesc('detected_at')->get());
    }

    public function store(ExceptionRequest $request, Shipment $shipment, ExceptionService $service): JsonResponse
    {
        $exception = $service->open($shipment, $request->validated(), $request->user());

        return (new ExceptionResource($exception))->response()->setStatusCode(201);
    }

    public function update(ExceptionUpdateRequest $request, ShipmentException $exception, ExceptionService $service): ExceptionResource
    {
        return new ExceptionResource($service->update($exception, $request->validated(), $request->user()));
    }
}
