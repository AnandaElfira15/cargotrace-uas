<?php

namespace App\Services;

use App\Enums\ShipmentStatus;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Adds historical tracking events and drives status transitions.
 * Old events are never overwritten.
 */
class TrackingService
{
    public const CHECKPOINT = 'CHECKPOINT';

    public function __construct(
        private EtaService $eta,
        private AuditService $audit,
        private NotificationService $notifications,
    ) {}

    /** Event types an operator may submit. */
    public static function allowedTypes(): array
    {
        return [
            ShipmentStatus::Booked->value, ShipmentStatus::PickedUp->value, ShipmentStatus::InTransit->value,
            ShipmentStatus::Delivered->value, ShipmentStatus::Cancelled->value, self::CHECKPOINT,
        ];
    }

    public function addEvent(Shipment $shipment, array $data, User $actor): TrackingEvent
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            $before = [
                'status' => $shipment->status->value,
                'delay_hours' => $shipment->delay_hours,
                'severity' => $shipment->delay_severity?->value,
                'is_delayed' => $shipment->isDelayed(),
            ];

            if ($shipment->status->isTerminal()) {
                $this->fail('event_type', "Shipment is {$shipment->status->value}; no further events can be added.");
            }

            $type = $data['event_type'];
            $occurredAt = Carbon::parse($data['occurred_at']);

            $this->assertChronology($shipment, $occurredAt);

            $newStatus = null;
            if ($type === self::CHECKPOINT) {
                if (! in_array($shipment->status, [ShipmentStatus::PickedUp, ShipmentStatus::InTransit], true)) {
                    $this->fail('event_type', 'Checkpoints can only be added while the shipment is PICKED_UP or IN_TRANSIT.');
                }
            } else {
                $newStatus = ShipmentStatus::from($type);
                if (! $shipment->status->canTransitionTo($newStatus)) {
                    $allowed = implode(', ', array_map(fn ($s) => $s->value, $shipment->status->allowedTransitions())) ?: 'none';
                    $this->fail('event_type', "Invalid status transition {$shipment->status->value} -> {$newStatus->value}. Allowed: {$allowed}.");
                }
            }

            [$locationId, $name, $lat, $lng] = $this->resolveLocation($data);

            $event = TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => $type,
                'occurred_at' => $occurredAt,
                'location_id' => $locationId,
                'location_name' => $name,
                'latitude' => $lat,
                'longitude' => $lng,
                'description' => $data['description'] ?? null,
                'is_exception' => false,
                'created_by' => $actor->id,
            ]);

            if ($newStatus) {
                $shipment->status = $newStatus;
                if ($newStatus === ShipmentStatus::Delivered) {
                    $shipment->actual_arrival = $occurredAt;
                }
            }
            if (! empty($data['estimated_arrival']) && $newStatus !== ShipmentStatus::Delivered) {
                $shipment->estimated_arrival = Carbon::parse($data['estimated_arrival']);
            }

            $this->eta->apply($shipment);
            $shipment->save();

            $this->audit->log($actor, 'tracking.added', $shipment, $before, [
                'event' => $type, 'status' => $shipment->status->value, 'delay_hours' => $shipment->delay_hours,
            ]);
            $this->notify($shipment, $before, $newStatus, $type);

            return $event;
        });
    }

    private function assertChronology(Shipment $shipment, Carbon $occurredAt): void
    {
        $last = $shipment->trackingEvents()->reorder()->orderByDesc('occurred_at')->first();
        if ($last && $occurredAt->lessThan($last->occurred_at)) {
            $this->fail('occurred_at', 'Event time cannot be earlier than the latest event ('.$last->occurred_at->format('Y-m-d H:i').').');
        }
        if ($occurredAt->greaterThan(now()->addMinutes(5))) {
            $this->fail('occurred_at', 'Event time cannot be in the future.');
        }
    }

    /** @return array{0: ?int, 1: ?string, 2: ?float, 3: ?float} */
    private function resolveLocation(array $data): array
    {
        if (! empty($data['location_id']) && ($loc = Location::find($data['location_id']))) {
            return [$loc->id, $loc->name, $loc->latitude, $loc->longitude];
        }

        return [
            null,
            $data['location_name'] ?? null,
            isset($data['latitude']) ? (float) $data['latitude'] : null,
            isset($data['longitude']) ? (float) $data['longitude'] : null,
        ];
    }

    private function notify(Shipment $shipment, array $before, ?ShipmentStatus $newStatus, string $type): void
    {
        $shipment->loadMissing('customer');
        $no = $shipment->shipment_number;

        if ($newStatus) {
            $this->notifications->notifyCustomer($shipment, 'status', "{$no} is now {$newStatus->value}");
        }

        $becameDelayed = ! $before['is_delayed'] && $shipment->isDelayed();
        $worse = $shipment->isDelayed() && $shipment->delay_severity && ($before['severity'] === null
            || \App\Enums\Severity::from($before['severity'])->weight() < $shipment->delay_severity->weight());
        if ($becameDelayed || $worse) {
            $this->notifications->notifyCustomer($shipment, 'delay', "{$no} is delayed ({$shipment->delay_severity->value})", $shipment->delay_reason);
            if ($shipment->delay_severity->value === 'HIGH') {
                $this->notifications->notifyAdmins($shipment, 'delay', "{$no} HIGH delay", $shipment->delay_reason);
            }
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
