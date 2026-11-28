<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Location::orderBy('name')->paginate(25));
    }

    public function store(LocationRequest $request, AuditService $audit): JsonResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'country']));

        return response()->json($location, 201);
    }
}
