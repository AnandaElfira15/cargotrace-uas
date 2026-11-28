<?php

namespace App\Models;

use App\Enums\TransportMode;
use Database\Factories\CarrierFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'transport_mode', 'contact_email', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'transport_mode' => TransportMode::class];
    }

    protected static function newFactory(): CarrierFactory
    {
        return CarrierFactory::new();
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }
}
