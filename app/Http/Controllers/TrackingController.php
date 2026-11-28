<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackingEventRequest;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function __construct(private TrackingService $service) {}

    /** Tracking centre: search by shipment number + global feed of the latest events. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));

        $found = $q === '' ? null : Shipment::query()->visibleTo($request->user())
            ->where('shipment_number', 'like', "%{$q}%")->with(['origin', 'destination', 'carrier'])->limit(10)->get();

        $events = TrackingEvent::query()
            ->whereHas('shipment', fn ($s) => $s->visibleTo($request->user()))
            ->with('shipment:id,shipment_number')
            ->orderByDesc('occurred_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('tracking.index', ['q' => $q, 'found' => $found, 'events' => $events]);
    }

    public function store(TrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->service->addEvent($shipment, $request->validated(), $request->user());

        return redirect()->to(route('shipments.show', $shipment).'#timeline')->with('success', 'Tracking event added.');
    }
}
