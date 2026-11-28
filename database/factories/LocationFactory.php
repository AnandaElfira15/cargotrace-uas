<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Location> */
class LocationFactory extends Factory
{
    protected $model = Location::class;

    public function definition(): array
    {
        return [
            'name' => 'Port of '.fake()->unique()->city(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'type' => 'PORT',
            'latitude' => fake()->latitude(-40, 55),
            'longitude' => fake()->longitude(-10, 120),
        ];
    }
}
