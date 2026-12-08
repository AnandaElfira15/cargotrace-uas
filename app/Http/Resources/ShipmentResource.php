<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Shipment */
class ShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'shipment_number' => $this->shipment_number,
            'scenario_group' => $this->scenario_group,
            'status' => $this->status->value,
            'transport_mode' => $this->transport_mode?->value,

            'cargo_type' => $this->cargo_type,
            'weight_kg' => $this->weight_kg,
            'volume_cbm' => $this->volume_cbm,

            'customer' => $this->whenLoaded('customer', fn () => [
                'id' => $this->customer->id,
                'name' => $this->customer->name,
            ]),

            'carrier' => $this->whenLoaded('carrier', fn () => [
                'id' => $this->carrier->id,
                'name' => $this->carrier->name,
                'code' => $this->carrier->code,
            ]),

            'origin' => $this->whenLoaded('origin', fn () => $this->origin?->only([
                'id',
                'name',
                'city',
                'country',
                'country_code',
                'continent',
                'type',
                'latitude',
                'longitude',
                'timezone',
            ])),

            'destination' => $this->whenLoaded('destination', fn () => $this->destination?->only([
                'id',
                'name',
                'city',
                'country',
                'country_code',
                'continent',
                'type',
                'latitude',
                'longitude',
                'timezone',
            ])),

            'expected_departure' => $this->expected_departure?->toIso8601String(),
            'expected_arrival' => $this->expected_arrival?->toIso8601String(),
            'estimated_arrival' => $this->estimated_arrival?->toIso8601String(),
            'actual_arrival' => $this->actual_arrival?->toIso8601String(),

            'delay' => [
                'is_delayed' => $this->isDelayed(),
                'threshold_hours' => $this->delayThresholdHours(),
                'exceeds_threshold' => $this->exceedsGroupThreshold(),
                'hours' => $this->delay_hours,
                'severity' => $this->delay_severity?->value,
                'reason' => $this->delay_reason,
            ],

            'items' => $this->whenLoaded(
                'items',
                fn () => $this->items->map(
                    fn ($item) => $item->only([
                        'id',
                        'description',
                        'quantity',
                        'weight_kg',
                    ])
                )
            ),

            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}