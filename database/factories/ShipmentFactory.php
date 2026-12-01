<?php

namespace Database\Factories;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    protected $model = Shipment::class;

    public function definition(): array
    {
        $departure = now()->addDays(2);
        $arrival = (clone $departure)->addDays(18);

        return [
            'shipment_number' => 'CT-'.now()->format('ym').'-'.fake()->unique()->numerify('####'),
            'scenario_group' => 'GROUP_B',
            'transport_mode' => 'SEA',
            'customer_id' => User::factory()->customer(),
            'carrier_id' => Carrier::factory(),
            'origin_id' => Location::factory(),
            'destination_id' => Location::factory(),
            'cargo_type' => fake()->randomElement(['Electronics', 'Textiles', 'Machinery', 'Food & Beverage']),
            'weight_kg' => fake()->randomFloat(2, 500, 20000),
            'volume_cbm' => fake()->randomFloat(2, 5, 60),
            'expected_departure' => $departure,
            'expected_arrival' => $arrival,
            'estimated_arrival' => $arrival,
            'status' => ShipmentStatus::Created,
        ];
    }

    public function status(ShipmentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }
}
