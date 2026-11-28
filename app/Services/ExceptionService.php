<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\Severity;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExceptionService
{
    public function __construct(
        private AuditService $audit,
        private NotificationService $notifications,
    ) {}

    public function open(Shipment $shipment, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($shipment, $data, $actor) {
            $detected = isset($data['detected_at']) ? Carbon::parse($data['detected_at']) : now();

            $exception = ShipmentException::create([
                'shipment_id' => $shipment->id,
                'type' => $data['type'],
                'severity' => $data['severity'],
                'status' => ExceptionStatus::Open,
                'description' => $data['description'] ?? null,
                'detected_at' => $detected,
                'reported_by' => $actor->id,
            ]);

            // Exceptions also appear on the timeline (flagged so the UI can style them differently).
            $loc = $shipment->currentLocationEvent();
            $last = $shipment->trackingEvents()->reorder()->orderByDesc('occurred_at')->first();
            $at = $last && $detected->lessThan($last->occurred_at) ? $last->occurred_at : $detected;
            TrackingEvent::create([
                'shipment_id' => $shipment->id,
                'event_type' => 'EXCEPTION',
                'occurred_at' => $at,
                'location_id' => $loc?->location_id,
                'location_name' => $loc?->location_name,
                'latitude' => $loc?->latitude,
                'longitude' => $loc?->longitude,
                'description' => $exception->type->value.': '.($data['description'] ?? 'Exception reported'),
                'is_exception' => true,
                'created_by' => $actor->id,
            ]);

            $this->audit->log($actor, 'exception.opened', $exception, null, $exception->only(['shipment_id', 'type', 'severity']));

            $shipment->loadMissing('customer');
            $title = "{$shipment->shipment_number}: {$exception->type->value} ({$exception->severity->value})";
            $this->notifications->notifyCustomer($shipment, 'exception', $title, $exception->description);
            if ($exception->severity === Severity::High) {
                $this->notifications->notifyAdmins($shipment, 'exception', $title, $exception->description);
            }

            return $exception;
        });
    }

    public function update(ShipmentException $exception, array $data, User $actor): ShipmentException
    {
        return DB::transaction(function () use ($exception, $data, $actor) {
            $old = $exception->only(['status', 'severity', 'resolution_note']);
            $new = ExceptionStatus::from($data['status']);

            if ($new !== $exception->status && ! in_array($new, $exception->status->allowedTransitions(), true)) {
                throw ValidationException::withMessages(['status' => "Invalid exception transition {$exception->status->value} -> {$new->value}."]);
            }

            $exception->status = $new;
            if (isset($data['severity'])) {
                $exception->severity = $data['severity'];
            }
            if (array_key_exists('resolution_note', $data)) {
                $exception->resolution_note = $data['resolution_note'];
            }
            if ($new === ExceptionStatus::Resolved && ! $exception->resolved_at) {
                $exception->resolved_at = now();
            }
            $exception->save();

            $this->audit->log($actor, 'exception.updated', $exception, $old, $exception->only(['status', 'severity', 'resolution_note']));

            $shipment = $exception->shipment()->with('customer')->first();
            if ($new === ExceptionStatus::Resolved) {
                $this->notifications->notifyCustomer($shipment, 'exception', "{$shipment->shipment_number}: {$exception->type->value} resolved", $exception->resolution_note);
            }

            return $exception;
        });
    }
}
