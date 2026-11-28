<?php

namespace App\Models;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Enums\TransportMode;
use Database\Factories\ShipmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    public const SORTABLE = ['shipment_number', 'status', 'expected_arrival', 'delay_hours', 'created_at'];

    protected $fillable = [
        'shipment_number', 'transport_mode', 'customer_id', 'carrier_id', 'origin_id', 'destination_id', 'created_by',
        'cargo_type', 'weight_kg', 'volume_cbm', 'expected_departure', 'expected_arrival',
        'estimated_arrival', 'actual_arrival', 'status', 'delay_hours', 'delay_severity', 'delay_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'transport_mode' => TransportMode::class,
            'delay_severity' => Severity::class,
            'expected_departure' => 'datetime',
            'expected_arrival' => 'datetime',
            'estimated_arrival' => 'datetime',
            'actual_arrival' => 'datetime',
            'weight_kg' => 'float',
            'volume_cbm' => 'float',
            'delay_hours' => 'float',
        ];
    }

    protected static function newFactory(): ShipmentFactory
    {
        return ShipmentFactory::new();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function carrier(): BelongsTo
    {
        return $this->belongsTo(Carrier::class);
    }

    public function origin(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'origin_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'destination_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShipmentItem::class);
    }

    /** One shipment has many historical tracking events (never overwritten). */
    public function trackingEvents(): HasMany
    {
        return $this->hasMany(TrackingEvent::class)->orderBy('occurred_at')->orderBy('id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ShipmentException::class);
    }

    public function isDelayed(): bool
    {
        return $this->delay_hours > 0 && $this->status !== ShipmentStatus::Cancelled;
    }

    /** Current location = newest tracking event that carries coordinates. */
    public function currentLocationEvent(): ?TrackingEvent
    {
        return $this->trackingEvents()->whereNotNull('latitude')->whereNotNull('longitude')
            ->reorder()->orderByDesc('occurred_at')->orderByDesc('id')->first();
    }

    /** Customers see only their own shipments; staff see everything. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isCustomer() ? $query->where('customer_id', $user->id) : $query;
    }

    /** Server-side search/filter/sort used by both the web UI and the REST API. */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        $query->when($f['q'] ?? null, fn ($q, $v) => $q->where('shipment_number', 'like', '%'.trim($v).'%'))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['transport_mode'] ?? null, fn ($q, $v) => $q->where('transport_mode', $v))
            ->when($f['carrier_id'] ?? null, fn ($q, $v) => $q->where('carrier_id', $v))
            ->when($f['origin_id'] ?? null, fn ($q, $v) => $q->where('origin_id', $v))
            ->when($f['destination_id'] ?? null, fn ($q, $v) => $q->where('destination_id', $v))
            ->when($f['from'] ?? null, fn ($q, $v) => $q->whereDate('expected_arrival', '>=', $v))
            ->when($f['to'] ?? null, fn ($q, $v) => $q->whereDate('expected_arrival', '<=', $v));

        if (($f['delayed'] ?? null) === 'yes') {
            $query->where('delay_hours', '>', 0)->where('status', '!=', ShipmentStatus::Cancelled->value);
        } elseif (($f['delayed'] ?? null) === 'no') {
            $query->where('delay_hours', '<=', 0);
        }

        $sort = in_array($f['sort'] ?? null, self::SORTABLE, true) ? $f['sort'] : 'created_at';
        $dir = ($f['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $dir)->orderByDesc('id');
    }
}
