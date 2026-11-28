<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionType;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Http\Requests\ShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\ShipmentService;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ShipmentController extends Controller
{
    public function __construct(private ShipmentService $service) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = Shipment::query()->visibleTo($request->user())
            ->with(['carrier', 'origin', 'destination', 'customer'])
            ->filter($request->all())
            ->paginate(config('cargotrace.per_page'))->withQueryString();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
            'statuses' => ShipmentStatus::cases(),
            'f' => $request->all(),
        ]);
    }

    public function create()
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', $this->formData(new Shipment));
    }

    public function store(ShipmentRequest $request): RedirectResponse
    {
        $shipment = $this->service->create($request->payload(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', "Shipment {$shipment->shipment_number} created.");
    }

    public function show(Shipment $shipment)
    {
        $this->authorize('view', $shipment);
        $shipment->load(['carrier', 'origin', 'destination', 'customer', 'items', 'trackingEvents.creator', 'exceptions.reporter']);

        return view('shipments.show', [
            'shipment' => $shipment,
            'map' => $this->service->mapPayload($shipment),
            'current' => $shipment->currentLocationEvent(),
            'allowedEvents' => array_merge(
                array_map(fn ($s) => $s->value, $shipment->status->allowedTransitions()),
                in_array($shipment->status, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit], true) ? [TrackingService::CHECKPOINT] : [],
            ),
            'locations' => Location::orderBy('name')->get(),
            'exceptionTypes' => ExceptionType::cases(),
            'severities' => Severity::cases(),
        ]);
    }

    public function edit(Shipment $shipment)
    {
        $this->authorize('update', $shipment);
        $shipment->load('items');

        return view('shipments.edit', $this->formData($shipment));
    }

    public function update(ShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->service->update($shipment, $request->payload(), $request->user());

        return redirect()->route('shipments.show', $shipment)->with('success', 'Shipment updated.');
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);
        $this->service->delete($shipment, $request->user());

        return redirect()->route('shipments.index')->with('success', 'Shipment deleted.');
    }

    private function formData(Shipment $shipment): array
    {
        return [
            'shipment' => $shipment,
            'customers' => User::where('role', Role::Customer->value)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('name')->get(),
        ];
    }
}
