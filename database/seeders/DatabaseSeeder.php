<?php

namespace Database\Seeders;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Role;
use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\AppNotification;
use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\TrackingEvent;
use App\Models\User;
use App\Services\EtaService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Synthetic but consistent demo data (documented in README).
 * Three transport modes: SEA (Southeast Asia -> Europe, the "Group A" scenario), AIR (same corridor by air freight)
 * and LAND (domestic trucking on Java). Statuses, tracking events, delays and exceptions are all derived from
 * the schedule, so the data never contradicts itself. Sea carriers use real company names only as sample data.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2611);
        $eta = app(EtaService::class);
        $now = now();

        $admin = $this->user('Admin CargoTrace', 'admin@cargotrace.test', 'CargoTrace HQ', Role::Admin);
        $operator = $this->user('Rina Operator', 'operator@cargotrace.test', 'CargoTrace Operations', Role::Operator);
        $this->user('Dimas Operator', 'operator2@cargotrace.test', 'CargoTrace Operations', Role::Operator);
        $customers = [
            $this->user('Sari Wijaya', 'customer@cargotrace.test', 'Sari Textiles', Role::Customer),
            $this->user('Budi Santoso', 'budi@cargotrace.test', 'Nusantara Electronics', Role::Customer),
            $this->user('Maya Putri', 'maya@cargotrace.test', 'Maya Coffee Export', Role::Customer),
            $this->user('Daniel Tan', 'daniel@cargotrace.test', 'Tan Marine Parts', Role::Customer),
        ];

        $plans = $this->plans();
        $i = 0;

        foreach ($plans as $mode => $plan) {
            $carriers = collect($plan['carriers'])->map(fn ($c) => Carrier::firstOrCreate(
                ['code' => $c[1]],
                ['name' => $c[0], 'transport_mode' => $mode, 'contact_email' => strtolower($c[1]).'@carrier.example', 'is_active' => true],
            ));
            $from = $this->locations($plan['from'], $plan['type']);
            $to = $this->locations($plan['to'], $plan['type']);

            for ($n = 0; $n < $plan['count']; $n++) {
                $i++;
                $created = $now->copy()->subHours($plan['recent'] && mt_rand(1, 100) <= 40 ? mt_rand(2, 72) : mt_rand($plan['recent'] ? 73 : 3, 24 * $plan['days']));
                $origin = $from[array_rand($from)];
                $dest = $to[array_rand($to)];
                $carrier = $carriers[mt_rand(0, $carriers->count() - 1)];
                $customer = $customers[($i + mt_rand(0, 2)) % count($customers)];
                [$cargoType, $itemNames] = $plan['cargo'][array_rand($plan['cargo'])];

                $prep = mt_rand(...$plan['prep']);
                $departure = $created->copy()->addHours($prep);
                $expected = $departure->copy()->addHours(mt_rand(...$plan['transit']))->addMinutes(mt_rand(0, 59));
                $delayH = mt_rand(1, 100) <= 32 ? $this->rf(...$plan['delay']) : 0;
                $etaAt = $expected->copy()->addMinutes((int) ($delayH * 60));
                if ($delayH == 0 && mt_rand(0, 1)) {
                    $etaAt = $expected->copy()->subHours(mt_rand(1, 6));
                }
                $cancelled = $now->lt($departure) && mt_rand(1, 100) <= 12;
                $bookedAt = $created->copy()->addHours(mt_rand(1, max(2, intdiv($prep, 2))));
                $t = $plan['text'];

                // ---- derive status & events strictly from the schedule ----
                $events = [['CREATED', $created, $origin, 'Shipment created.']];

                if ($cancelled) {
                    $status = ShipmentStatus::Cancelled;
                    $events[] = ['BOOKED', min($bookedAt, $now), $origin, 'Booking confirmed with carrier.'];
                    $events[] = ['CANCELLED', min($bookedAt->copy()->addHours(6), $now), $origin, 'Cancelled at customer request.'];
                } else {
                    $status = ShipmentStatus::Created;
                    if ($now->gte($bookedAt)) {
                        $status = ShipmentStatus::Booked;
                        $events[] = ['BOOKED', $bookedAt, $origin, 'Booking confirmed with '.$carrier->name.'.'];
                    }
                    if ($now->gte($departure)) {
                        $status = ShipmentStatus::PickedUp;
                        $events[] = ['PICKED_UP', $departure, $origin, $t['pickup']];
                    }
                    $transitAt = $departure->copy()->addHours($plan['offset']);
                    if ($now->gte($transitAt)) {
                        $status = ShipmentStatus::InTransit;
                        $events[] = ['IN_TRANSIT', $transitAt, $origin, $t['depart']];
                        $span = max((int) $departure->diffInMinutes($etaAt), 1);
                        foreach ($plan['waypoints'] as [$share, $name, $lat, $lng]) {
                            $at = $departure->copy()->addMinutes((int) ($span * $share));
                            if ($at->lt($now)) {
                                $events[] = ['CHECKPOINT', $at, ['name' => $name, 'latitude' => $lat, 'longitude' => $lng, 'id' => null], sprintf($t['pass'], $name)];
                            }
                        }
                    }
                    if ($now->gte($etaAt) && $status === ShipmentStatus::InTransit) {
                        $status = ShipmentStatus::Delivered;
                        $events[] = ['DELIVERED', $etaAt, $dest, 'Delivered to consignee at '.$dest['name'].'.'];
                    }
                }

                $shipment = new Shipment([
                    'shipment_number' => 'CT-'.$created->format('ym').'-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'transport_mode' => $mode,
                    'customer_id' => $customer->id,
                    'carrier_id' => $carrier->id,
                    'origin_id' => $origin['id'],
                    'destination_id' => $dest['id'],
                    'created_by' => $operator->id,
                    'cargo_type' => $cargoType,
                    'weight_kg' => $this->rf(...$plan['weight']),
                    'volume_cbm' => $this->rf(...$plan['volume']),
                    'expected_departure' => $departure,
                    'expected_arrival' => $expected,
                    'estimated_arrival' => $etaAt,
                    'actual_arrival' => $status === ShipmentStatus::Delivered ? $etaAt : null,
                    'status' => $status,
                ]);
                $shipment->created_at = $created;
                $shipment->updated_at = collect($events)->max(fn ($e) => $e[1]);
                $eta->apply($shipment);
                $shipment->save();

                foreach (array_slice($itemNames, 0, mt_rand(1, 3)) as $name) {
                    $shipment->items()->create(['description' => $name, 'quantity' => mt_rand(1, 40), 'weight_kg' => $this->rf(5, max(10, $plan['weight'][1] / 25))]);
                }

                // ---- optional exception (only once the cargo is moving) ----
                $exception = null;
                $transitEvent = collect($events)->first(fn ($e) => $e[0] === 'IN_TRANSIT');
                if ($transitEvent && ! $cancelled && mt_rand(1, 100) <= 32) {
                    $lastCp = collect($events)->last(fn ($e) => in_array($e[0], ['CHECKPOINT', 'IN_TRANSIT'], true));
                    $windowEnd = min($now, $etaAt);
                    $minutes = max((int) $transitEvent[1]->diffInMinutes($windowEnd) - 60, 1);
                    $detected = $transitEvent[1]->copy()->addMinutes(mt_rand(60, 60 + $minutes));
                    if ($detected->lt($now)) {
                        $sev = $this->weighted([[Severity::High, 25], [Severity::Medium, 40], [Severity::Low, 35]]);
                        $exStatus = $status === ShipmentStatus::Delivered
                            ? ExceptionStatus::Resolved
                            : $this->weighted([[ExceptionStatus::Open, 45], [ExceptionStatus::Investigating, 30], [ExceptionStatus::Resolved, 25]]);
                        $type = ExceptionType::cases()[array_rand(ExceptionType::cases())];
                        $resolvedAt = $exStatus === ExceptionStatus::Resolved ? min($detected->copy()->addHours(mt_rand(6, 60)), $now) : null;

                        $exception = ShipmentException::create([
                            'shipment_id' => $shipment->id, 'type' => $type, 'severity' => $sev, 'status' => $exStatus,
                            'description' => $this->describe($type, $mode, $dest['name']),
                            'detected_at' => $detected, 'resolved_at' => $resolvedAt,
                            'resolution_note' => $resolvedAt ? 'Issue cleared with carrier / authorities.' : null,
                            'reported_by' => $operator->id,
                        ]);
                        $events[] = ['EXCEPTION', $detected, $lastCp[2], $type->value.': '.$exception->description, true];
                    }
                }

                // ---- persist events chronologically (never overwritten) ----
                usort($events, fn ($a, $b) => $a[1]->getTimestamp() <=> $b[1]->getTimestamp());
                foreach ($events as $e) {
                    $loc = $e[2];
                    TrackingEvent::create([
                        'shipment_id' => $shipment->id, 'event_type' => $e[0], 'occurred_at' => $e[1],
                        'location_id' => $loc['id'] ?? null, 'location_name' => $loc['name'],
                        'latitude' => $loc['latitude'], 'longitude' => $loc['longitude'],
                        'description' => $e[3], 'is_exception' => $e[4] ?? false, 'created_by' => $operator->id,
                    ]);
                }

                // ---- audit + notifications ----
                $log = new AuditLog(['user_id' => $operator->id, 'action' => 'shipment.created', 'entity_type' => 'Shipment', 'entity_id' => $shipment->id,
                    'new_values' => ['shipment_number' => $shipment->shipment_number, 'status' => 'CREATED'], 'ip_address' => '10.0.0.5']);
                $log->created_at = $created;
                $log->save();

                if ($shipment->delay_hours > 0 && ! $cancelled) {
                    $this->notify($customer, $shipment, 'delay', "{$shipment->shipment_number} is delayed ({$shipment->delay_severity->value})", $shipment->delay_reason, $now);
                }
                if ($exception && $exception->status !== ExceptionStatus::Resolved) {
                    $title = "{$shipment->shipment_number}: {$exception->type->value} ({$exception->severity->value})";
                    $this->notify($customer, $shipment, 'exception', $title, $exception->description, $exception->detected_at);
                    if ($exception->severity === Severity::High) {
                        $this->notify($admin, $shipment, 'exception', $title, $exception->description, $exception->detected_at);
                    }
                }
            }
        }
    }

    /** One plan per transport mode: places, carriers, durations, cargo and wording. */
    private function plans(): array
    {
        return [
            'SEA' => [
                'count' => 52, 'days' => 70, 'recent' => false, 'type' => 'PORT',
                'prep' => [36, 72], 'transit' => [22 * 24, 28 * 24], 'offset' => 24, 'delay' => [1, 40],
                'weight' => [800, 24000], 'volume' => [8, 62],
                'carriers' => [['Maersk Line', 'MAEU'], ['MSC', 'MSCU'], ['CMA CGM', 'CMDU'], ['Evergreen', 'EGLV'], ['ONE', 'ONEY']],
                'from' => [
                    ['Port of Singapore', 'Singapore', 'Singapore', 1.2644, 103.8222],
                    ['Tanjung Priok', 'Jakarta', 'Indonesia', -6.1040, 106.8800],
                    ['Tanjung Perak', 'Surabaya', 'Indonesia', -7.2000, 112.7300],
                    ['Port Klang', 'Port Klang', 'Malaysia', 3.0000, 101.3900],
                    ['Laem Chabang', 'Laem Chabang', 'Thailand', 13.0800, 100.8800],
                    ['Port of Manila', 'Manila', 'Philippines', 14.5995, 120.9500],
                ],
                'to' => [
                    ['Port of Rotterdam', 'Rotterdam', 'Netherlands', 51.9490, 4.1420],
                    ['Port of Hamburg', 'Hamburg', 'Germany', 53.5400, 9.9700],
                    ['Port of Antwerp', 'Antwerp', 'Belgium', 51.2700, 4.3400],
                    ['Port of Felixstowe', 'Felixstowe', 'United Kingdom', 51.9540, 1.3510],
                    ['Port of Le Havre', 'Le Havre', 'France', 49.4800, 0.1100],
                    ['Port of Genoa', 'Genoa', 'Italy', 44.4100, 8.9300],
                    ['Port of Valencia', 'Valencia', 'Spain', 39.4400, -0.3200],
                ],
                'waypoints' => [
                    [0.25, 'Colombo (transshipment)', 6.9271, 79.8612],
                    [0.55, 'Port Said (Suez Canal)', 31.2653, 32.3019],
                    [0.80, 'Algeciras (Strait of Gibraltar)', 36.1408, -5.4562],
                ],
                'text' => ['pickup' => 'Container picked up and gated in at terminal.', 'depart' => 'Vessel departed origin port.', 'pass' => 'Vessel passed %s.'],
                'cargo' => [
                    ['Electronics', ['Laptops', 'Smartphones', 'Headphones']],
                    ['Textiles', ['Batik shirts', 'T-shirts', 'Jeans']],
                    ['Furniture', ['Teak tables', 'Rattan chairs', 'Wooden wardrobes']],
                    ['Food & Beverage', ['Gayo coffee beans', 'Instant noodles', 'Palm sugar']],
                    ['Machinery', ['Coffee machines', 'Generators', 'Water pumps']],
                ],
            ],
            'AIR' => [
                'count' => 20, 'days' => 30, 'recent' => true, 'type' => 'AIRPORT',
                'prep' => [10, 30], 'transit' => [20, 44], 'offset' => 3, 'delay' => [1, 18],
                'weight' => [20, 900], 'volume' => [0.5, 6],
                'carriers' => [['SkyBridge Air Cargo', 'SKYB'], ['AeroLink Express', 'AERL'], ['Borneo Air Freight', 'BORN']],
                'from' => [
                    ['Soekarno-Hatta Airport (CGK)', 'Jakarta', 'Indonesia', -6.1256, 106.6559],
                    ['Changi Airport (SIN)', 'Singapore', 'Singapore', 1.3644, 103.9915],
                    ['Kuala Lumpur Airport (KUL)', 'Kuala Lumpur', 'Malaysia', 2.7456, 101.7099],
                    ['Suvarnabhumi Airport (BKK)', 'Bangkok', 'Thailand', 13.6900, 100.7501],
                ],
                'to' => [
                    ['Schiphol Airport (AMS)', 'Amsterdam', 'Netherlands', 52.3105, 4.7683],
                    ['Frankfurt Airport (FRA)', 'Frankfurt', 'Germany', 50.0379, 8.5622],
                    ['Heathrow Airport (LHR)', 'London', 'United Kingdom', 51.4700, -0.4543],
                    ['Charles de Gaulle Airport (CDG)', 'Paris', 'France', 49.0097, 2.5479],
                ],
                'waypoints' => [[0.5, 'Dubai (transit hub)', 25.2532, 55.3657]],
                'text' => ['pickup' => 'Cargo received at airline cargo terminal.', 'depart' => 'Flight departed origin airport.', 'pass' => 'Flight transited via %s.'],
                'cargo' => [
                    ['Electronics', ['Laptops', 'Smartphones', 'Smart watches']],
                    ['Medical Supplies', ['Face masks', 'Vitamin boxes', 'Thermometers']],
                    ['Fashion', ['Sneakers', 'Handbags', 'Sunglasses']],
                    ['Perishables', ['Mangosteen', 'Orchids', 'Frozen shrimp']],
                ],
            ],
            'LAND' => [
                'count' => 14, 'days' => 30, 'recent' => true, 'type' => 'WAREHOUSE',
                'prep' => [6, 24], 'transit' => [18, 60], 'offset' => 2, 'delay' => [1, 26],
                'weight' => [300, 8000], 'volume' => [3, 30],
                'carriers' => [['Trans Jawa Trucking', 'TJTR'], ['Lintas Nusantara Logistik', 'LNLG'], ['Kilat Cargo Darat', 'KLCD']],
                'from' => [
                    ['Jakarta Cargo Depot', 'Jakarta', 'Indonesia', -6.2088, 106.8456],
                    ['Bandung Hub', 'Bandung', 'Indonesia', -6.9175, 107.6191],
                ],
                'to' => [
                    ['Surabaya Depot', 'Surabaya', 'Indonesia', -7.2575, 112.7521],
                    ['Malang Hub', 'Malang', 'Indonesia', -7.9666, 112.6326],
                ],
                'waypoints' => [
                    [0.35, 'Cirebon (rest stop)', -6.7063, 108.5570],
                    [0.70, 'Solo (transit hub)', -7.5666, 110.8167],
                ],
                'text' => ['pickup' => 'Cargo loaded onto truck.', 'depart' => 'Truck departed origin depot.', 'pass' => 'Truck passed %s.'],
                'cargo' => [
                    ['Food & Beverage', ['Instant noodles', 'Bottled tea', 'Tempeh chips']],
                    ['Furniture', ['Teak tables', 'Rattan chairs', 'Mattresses']],
                    ['Textiles', ['Batik shirts', 'School uniforms', 'Towels']],
                    ['Building Materials', ['Cement bags', 'Paint cans', 'Ceramic tiles']],
                ],
            ],
        ];
    }

    private function user(string $name, string $email, string $company, Role $role): User
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'company' => $company, 'password' => 'password']);
        $user->role = $role; // role is deliberately not mass-assignable
        $user->save();

        return $user;
    }

    /** @return array<int, array{id:int,name:string,latitude:float,longitude:float}> */
    private function locations(array $rows, string $type): array
    {
        return array_map(function ($r) use ($type) {
            $l = Location::firstOrCreate(['name' => $r[0], 'country' => $r[2]], ['city' => $r[1], 'type' => $type, 'latitude' => $r[3], 'longitude' => $r[4]]);

            return ['id' => $l->id, 'name' => $l->name, 'latitude' => $l->latitude, 'longitude' => $l->longitude];
        }, $rows);
    }

    private function notify(User $user, Shipment $s, string $type, string $title, ?string $msg, Carbon $at): void
    {
        $n = new AppNotification(['user_id' => $user->id, 'shipment_id' => $s->id, 'type' => $type, 'title' => $title, 'message' => $msg, 'read_at' => mt_rand(0, 100) < 35 ? $at : null]);
        $n->created_at = $at;
        $n->updated_at = $at;
        $n->save();
    }

    private function describe(ExceptionType $t, string $mode, string $dest): string
    {
        $veh = ['SEA' => 'vessel', 'AIR' => 'flight', 'LAND' => 'truck'][$mode];

        return match ($t) {
            ExceptionType::CustomsHold => 'Cargo held for customs inspection.',
            ExceptionType::WeatherDelay => match ($mode) {
                'AIR' => 'Flight rerouted around storms.',
                'LAND' => 'Flooding slowed the route.',
                default => 'Vessel slowed by severe weather on route.',
            },
            ExceptionType::PortCongestion => match ($mode) {
                'AIR' => "Ground handling backlog at {$dest}.",
                'LAND' => "Heavy traffic and road works near {$dest}.",
                default => "Berth waiting time increased near {$dest}.",
            },
            ExceptionType::Damaged => match ($mode) {
                'AIR' => 'Cargo reported damaged during loading.',
                'LAND' => 'Cargo shifted and was damaged in transit.',
                default => 'Container reported damaged during handling.',
            },
            ExceptionType::Misrouted => "Cargo loaded on the wrong {$veh}.",
            ExceptionType::DocumentationIssue => match ($mode) {
                'AIR' => 'Air waybill mismatch needs correction.',
                'LAND' => 'Delivery order (surat jalan) mismatch needs correction.',
                default => 'Bill of lading mismatch needs correction.',
            },
        };
    }

    private function rf(float $a, float $b): float
    {
        return round($a + mt_rand() / mt_getrandmax() * ($b - $a), 2);
    }

    /** @param array<int, array{0: mixed, 1: int}> $choices */
    private function weighted(array $choices): mixed
    {
        $roll = mt_rand(1, array_sum(array_column($choices, 1)));
        foreach ($choices as [$value, $w]) {
            if (($roll -= $w) <= 0) {
                return $value;
            }
        }

        return $choices[0][0];
    }
}
