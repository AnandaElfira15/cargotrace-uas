<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShipmentService
{
    public function __construct(
        private EtaService $eta,
        private AuditService $audit,
        private NotificationService $notifications,
    ) {}

    public function create(array $data, User $actor): Shipment
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            unset($data['items']);

            $data['transport_mode'] = $data['transport_mode'] ?? 'SEA';
            $data['scenario_group'] = $data['scenario_group'] ?? 'GROUP_B';
            $shipment = new Shipment($data);
            $shipment->shipment_number = $this->nextNumber();
            $shipment->created_by = $actor->id;
            $shipment->status = ShipmentStatus::Created;
            $shipment->estimated_arrival ??= $shipment->expected_arrival;
            $this->eta->apply($shipment);
            $shipment->save();

            foreach ($items as $item) {
                $shipment->items()->create($item);
            }

            // First historical event for the timeline.
            $origin = Location::find($shipment->origin_id);
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => ShipmentStatus::Created->value,
                'occurred_at' => now(),
                'location_id' => $origin?->id,
                'location_name' => $origin?->name,
                'latitude' => $origin?->latitude,
                'longitude' => $origin?->longitude,
                'description' => 'Shipment created.',
                'created_by' => $actor->id,
            ]);

            $this->audit->log($actor, 'shipment.created', $shipment, null, $shipment->only(['shipment_number', 'customer_id', 'carrier_id', 'status']));
            $shipment->load('customer');
            $this->notifications->notifyCustomer($shipment, 'shipment', "Shipment {$shipment->shipment_number} created", 'Your shipment has been registered.');

            return $shipment;
        });
    }

    /** Status is NOT editable here; it only changes through TrackingService (validated transitions). */
    public function update(Shipment $shipment, array $data, User $actor): Shipment
    {
        if ($shipment->status->isTerminal()) {
            throw ValidationException::withMessages(['status' => "A {$shipment->status->value} shipment can no longer be edited."]);
        }

        return DB::transaction(function () use ($shipment, $data, $actor) {
            $wasDelayed = $shipment->isDelayed();
            $items = $data['items'] ?? null;
            unset($data['items']);

            $old = $shipment->only(array_keys($data));
            $shipment->fill($data);
            $this->eta->apply($shipment);
            $shipment->save();

            if (! $wasDelayed && $shipment->isDelayed()) {
                $shipment->loadMissing('customer');
                $title = "{$shipment->shipment_number} is delayed ({$shipment->delay_severity?->value})";
                $this->notifications->notifyCustomer($shipment, 'delay', $title, $shipment->delay_reason);
                if ($shipment->delay_severity?->value === 'HIGH') {
                    $this->notifications->notifyAdmins($shipment, 'delay', "{$shipment->shipment_number} HIGH delay", $shipment->delay_reason);
                }
            }

            if (is_array($items)) {
                $shipment->items()->delete();
                foreach ($items as $item) {
                    $shipment->items()->create($item);
                }
            }

            $this->audit->log($actor, 'shipment.updated', $shipment, $old, $shipment->only(array_keys($data)));

            return $shipment;
        });
    }

    public function delete(Shipment $shipment, User $actor): void
    {
        if (! in_array($shipment->status, [ShipmentStatus::Created, ShipmentStatus::Cancelled], true)) {
            throw ValidationException::withMessages(['status' => 'Only CREATED or CANCELLED shipments can be deleted. Use tracking events to cancel.']);
        }

        DB::transaction(function () use ($shipment, $actor) {
            $this->audit->log($actor, 'shipment.deleted', $shipment, $shipment->only(['shipment_number', 'status']), null);
            $shipment->delete();
        });
    }

    /** CT-YYMM-0001 style number, unique. */
    public function nextNumber(): string
    {
        $prefix = 'CT-'.now()->format('ym').'-';
        $last = Shipment::where('shipment_number', 'like', $prefix.'%')->orderByDesc('shipment_number')->value('shipment_number');
        $seq = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    /** GeoJSON-ish payload used by the Leaflet map. */
    public function mapPayload(Shipment $shipment): array
    {
        $shipment->loadMissing(['origin', 'destination']);
        $events = $shipment->trackingEvents()->whereNotNull('latitude')->whereNotNull('longitude')->get();

        return [
            'id' => $shipment->id,
            'number' => $shipment->shipment_number,
            'status' => $shipment->status->value,
            'origin' => $this->point($shipment->origin->name, $shipment->origin->latitude, $shipment->origin->longitude),
            'destination' => $this->point($shipment->destination->name, $shipment->destination->latitude, $shipment->destination->longitude),
            'points' => $events->map(fn (TrackingEvent $e) => [
                'lat' => $e->latitude, 'lng' => $e->longitude,
                'type' => $e->event_type, 'exception' => $e->is_exception,
                'time' => $e->occurred_at->format('Y-m-d H:i'),
                'location' => $e->location_name,
            ])->values()->all(),
        ];
    }

    private function point(string $name, float $lat, float $lng): array
    {
        return ['name' => $name, 'lat' => $lat, 'lng' => $lng];
    }
}
