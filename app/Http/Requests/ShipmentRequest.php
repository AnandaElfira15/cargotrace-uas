<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\TransportMode;
use App\Models\Carrier;
use App\Models\Location;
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
            'scenario_group' => [$partial, Rule::in(array_keys(config('cargotrace.scenarios', [])))],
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

            $scenarioGroup = $this->input('scenario_group') ?? $existing?->scenario_group ?? 'GROUP_B';
            if ($mode === 'LAND' && in_array($scenarioGroup, ['GROUP_A', 'GROUP_B', 'GROUP_C'], true)) {
                $v->errors()->add('transport_mode', 'Intercontinental scenarios use SEA or AIR; LAND is reserved for REGIONAL shipments.');
            }
            if ($scenarioGroup === 'REGIONAL' && $mode !== 'LAND') {
                $v->errors()->add('transport_mode', 'REGIONAL shipments must use LAND transport.');
            }
            $origin = Location::find($this->input('origin_id') ?? $existing?->origin_id);
            $destination = Location::find($this->input('destination_id') ?? $existing?->destination_id);
            if ($origin && $destination && in_array($scenarioGroup, ['GROUP_A', 'GROUP_B', 'GROUP_C'], true)) {
                $originContinent = $this->continentFor($origin);
                $destinationContinent = $this->continentFor($destination);
                $originCountry = strtolower(trim($origin->country));
                $southEastAsia = ['indonesia', 'singapore', 'malaysia', 'thailand', 'philippines', 'vietnam', 'cambodia', 'laos', 'myanmar', 'brunei', 'timor-leste'];

                // Older/custom locations without geographic metadata remain usable; known locations are checked strictly.
                if ($originContinent && $destinationContinent) {
                    $valid = match ($scenarioGroup) {
                        'GROUP_A' => in_array($originCountry, $southEastAsia, true) && $destinationContinent === 'Europe',
                        'GROUP_B' => $originContinent === 'Asia' && $destinationContinent === 'North America',
                        'GROUP_C' => in_array($originCountry, $southEastAsia, true) && strtolower(trim($destination->country)) === 'australia',
                        default => true,
                    };
                    if (! $valid) {
                        $routeText = match ($scenarioGroup) {
                            'GROUP_A' => 'Skenario A membutuhkan rute Asia Tenggara ke Eropa.',
                            'GROUP_B' => 'Skenario B membutuhkan rute Asia ke Amerika Utara.',
                            'GROUP_C' => 'Skenario C membutuhkan rute Asia Tenggara ke Australia.',
                            default => 'Rute tidak sesuai dengan skenario.',
                        };
                        $v->errors()->add('destination_id', $routeText);
                    }
                }
            }
        });
    }

    private function continentFor(Location $location): ?string
    {
        if ($location->continent) {
            return $location->continent;
        }

        return match (strtolower(trim($location->country))) {
            'indonesia', 'singapore', 'malaysia', 'thailand', 'philippines', 'vietnam', 'cambodia', 'laos', 'myanmar', 'brunei', 'timor-leste', 'sri lanka', 'china', 'japan', 'south korea', 'india', 'united arab emirates' => 'Asia',
            'netherlands', 'germany', 'belgium', 'united kingdom', 'france', 'italy', 'spain' => 'Europe',
            'united states', 'canada', 'mexico' => 'North America',
            'australia' => 'Oceania',
            default => null,
        };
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
