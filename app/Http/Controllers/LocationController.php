<?php

namespace App\Http\Controllers;

use App\Http\Requests\LocationRequest;
use App\Models\Location;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $locations = Location::query()
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%")->orWhere('city', 'like', "%{$v}%")->orWhere('country', 'like', "%{$v}%"))
            ->orderBy('country')->orderBy('name')->paginate(config('cargotrace.per_page'))->withQueryString();

        return view('locations.index', ['locations' => $locations, 'edit' => $request->query('edit') ? Location::find($request->query('edit')) : null, 'types' => Location::TYPES]);
    }

    public function store(LocationRequest $request, AuditService $audit): RedirectResponse
    {
        $location = Location::create($request->validated());
        $audit->log($request->user(), 'location.created', $location, null, $location->only(['name', 'country']));

        return redirect()->route('locations.index')->with('success', 'Location created.');
    }

    public function update(LocationRequest $request, Location $location, AuditService $audit): RedirectResponse
    {
        $old = $location->only(['name', 'city', 'country', 'latitude', 'longitude']);
        $location->update($request->validated());
        $audit->log($request->user(), 'location.updated', $location, $old, $location->only(array_keys($old)));

        return redirect()->route('locations.index')->with('success', 'Location updated.');
    }

    public function destroy(Request $request, Location $location, AuditService $audit): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        $used = \App\Models\Shipment::where('origin_id', $location->id)->orWhere('destination_id', $location->id)->exists();
        if ($used) {
            return back()->withErrors(['location' => 'This location is used by shipments and cannot be deleted.']);
        }
        $audit->log($request->user(), 'location.deleted', $location, $location->only(['name', 'country']));
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }
}
