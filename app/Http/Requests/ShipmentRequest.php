<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Used for both create and update (web + API). */
class ShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $shipment = $this->route('shipment');

        return $shipment instanceof Shipment
            ? $this->user()->can('update', $shipment)
            : $this->user()->can('create', Shipment::class);
    }

    public function rules(): array
    {
        $partial = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'transport_mode' => ['sometimes', Rule::enum(TransportMode::class)],
            'customer_id' => [$partial, Rule::exists('users', 'id')->where('role', Role::Customer->value)],
            'carrier_id' => [$partial, Rule::exists('carriers', 'id')->where('is_active', true)],
            'origin_id' => [$partial, 'exists:locations,id', 'different:destination_id'],
            'destination_id' => [$partial, 'exists:locations,id'],
            'cargo_type' => [$partial, 'string', 'max:60'],
            'weight_kg' => [$partial, 'numeric', 'min:0.01', 'max:99999999'],
            'volume_cbm' => [$partial, 'numeric', 'min:0.01', 'max:99999999'],
            'expected_departure' => [$partial, 'date'],
            'expected_arrival' => [$partial, 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date', 'after:expected_departure'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['required', 'string', 'max:255'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.weight_kg' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /** Business rule: the carrier must operate the shipment's transport mode (sea / air / land). */
    public function withValidator($validator): void
    {
        $validator->after(function ($v) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }
            $shipment = $this->route('shipment');
            $existing = $shipment instanceof Shipment ? $shipment : null;
            $mode = $this->input('transport_mode') ?? $existing?->transport_mode?->value ?? TransportMode::Sea->value;
            $carrier = Carrier::find($this->input('carrier_id') ?? $existing?->carrier_id);

            if ($carrier && $carrier->transport_mode?->value !== $mode) {
                $v->errors()->add('carrier_id', "{$carrier->name} only operates {$carrier->transport_mode?->label()}, but the shipment mode is ".TransportMode::from($mode)->label().'.');
            }
        });
    }

    /** Only whitelisted keys reach the service layer (status/number/etc. can never be mass-assigned). */
    public function payload(): array
    {
        $data = $this->validated();
        if (isset($data['items'])) {
            $data['items'] = array_map(fn ($i) => ['description' => $i['description'], 'quantity' => $i['quantity'], 'weight_kg' => $i['weight_kg'] ?? 0], $data['items']);
        }

        return $data;
    }
}
