<?php

namespace App\Enums;

/** How a shipment travels. Carriers and locations are matched to the mode (see ShipmentRequest). */
enum TransportMode: string
{
    case Sea = 'SEA';
    case Air = 'AIR';
    case Land = 'LAND';

    public function label(): string
    {
        return match ($this) {
            self::Sea => 'Sea freight',
            self::Air => 'Air freight',
            self::Land => 'Land freight',
        };
    }

    /** Location types that make sense as origin/destination for this mode. */
    public function locationTypes(): array
    {
        return match ($this) {
            self::Sea => ['PORT'],
            self::Air => ['AIRPORT'],
            self::Land => ['WAREHOUSE', 'CITY'],
        };
    }
}
