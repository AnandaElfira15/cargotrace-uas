<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    use HasFactory;

    public const TYPES = ['PORT', 'AIRPORT', 'WAREHOUSE', 'CITY'];

    protected $fillable = ['name', 'city', 'country', 'country_code', 'continent', 'timezone', 'type', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }

    protected static function newFactory(): LocationFactory
    {
        return LocationFactory::new();
    }
}
