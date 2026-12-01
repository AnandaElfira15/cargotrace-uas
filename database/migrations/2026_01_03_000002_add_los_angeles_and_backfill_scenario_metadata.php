<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Enrich existing locations without replacing their names, coordinates, or other records.
        $countryMeta = [
            'Indonesia' => ['ID', 'Asia', 'Asia/Jakarta'],
            'Singapore' => ['SG', 'Asia', 'Asia/Singapore'],
            'Malaysia' => ['MY', 'Asia', 'Asia/Kuala_Lumpur'],
            'Thailand' => ['TH', 'Asia', 'Asia/Bangkok'],
            'Philippines' => ['PH', 'Asia', 'Asia/Manila'],
            'Vietnam' => ['VN', 'Asia', 'Asia/Ho_Chi_Minh'],
            'Cambodia' => ['KH', 'Asia', 'Asia/Phnom_Penh'],
            'Laos' => ['LA', 'Asia', 'Asia/Vientiane'],
            'Myanmar' => ['MM', 'Asia', 'Asia/Yangon'],
            'Brunei' => ['BN', 'Asia', 'Asia/Brunei'],
            'Timor-Leste' => ['TL', 'Asia', 'Asia/Dili'],
            'China' => ['CN', 'Asia', 'Asia/Shanghai'],
            'South Korea' => ['KR', 'Asia', 'Asia/Seoul'],
            'Japan' => ['JP', 'Asia', 'Asia/Tokyo'],
            'Sri Lanka' => ['LK', 'Asia', 'Asia/Colombo'],
            'Netherlands' => ['NL', 'Europe', 'Europe/Amsterdam'],
            'Germany' => ['DE', 'Europe', 'Europe/Berlin'],
            'Belgium' => ['BE', 'Europe', 'Europe/Brussels'],
            'United Kingdom' => ['GB', 'Europe', 'Europe/London'],
            'France' => ['FR', 'Europe', 'Europe/Paris'],
            'Italy' => ['IT', 'Europe', 'Europe/Rome'],
            'Spain' => ['ES', 'Europe', 'Europe/Madrid'],
            'United States' => ['US', 'North America', 'America/Los_Angeles'],
            'Canada' => ['CA', 'North America', 'America/Vancouver'],
            'Mexico' => ['MX', 'North America', 'America/Mexico_City'],
            'Australia' => ['AU', 'Oceania', 'Australia/Sydney'],
            'United Arab Emirates' => ['AE', 'Asia', 'Asia/Dubai'],
            'South Africa' => ['ZA', 'Africa', 'Africa/Johannesburg'],
            'Brazil' => ['BR', 'South America', 'America/Sao_Paulo'],
            'India' => ['IN', 'Asia', 'Asia/Kolkata'],
            'Chile' => ['CL', 'South America', 'America/Santiago'],
        ];

        foreach (DB::table('locations')->get() as $location) {
            $meta = $countryMeta[$location->country] ?? null;
            if (! $meta) {
                continue;
            }

            $changes = [];
            if (empty($location->country_code)) $changes['country_code'] = $meta[0];
            if (empty($location->continent)) $changes['continent'] = $meta[1];
            if (empty($location->timezone)) $changes['timezone'] = $meta[2];
            if ($changes) {
                DB::table('locations')->where('id', $location->id)->update($changes);
            }
        }

        // Ensure the already-approved Australian destination exists in clean installations too.
        $portBotany = [
            'name' => 'Port Botany',
            'city' => 'Sydney',
            'country' => 'Australia',
            'country_code' => 'AU',
            'continent' => 'Oceania',
            'timezone' => 'Australia/Sydney',
            'type' => 'PORT',
            'latitude' => -33.9680,
            'longitude' => 151.2310,
            'updated_at' => now(),
        ];
        $existingBotany = DB::table('locations')->where('name', $portBotany['name'])->where('country', $portBotany['country'])->first();
        if ($existingBotany) {
            DB::table('locations')->where('id', $existingBotany->id)->update($portBotany);
        } else {
            $portBotany['created_at'] = now();
            DB::table('locations')->insert($portBotany);
        }

        // Add the approved North American destination once; never duplicate it on later deploys.
        $losAngeles = [
            'name' => 'Port of Los Angeles',
            'city' => 'Los Angeles',
            'country' => 'United States',
            'country_code' => 'US',
            'continent' => 'North America',
            'timezone' => 'America/Los_Angeles',
            'type' => 'PORT',
            'latitude' => 33.7405,
            'longitude' => -118.2720,
            'updated_at' => now(),
        ];
        $existing = DB::table('locations')->where('name', $losAngeles['name'])->where('country', $losAngeles['country'])->first();
        if ($existing) {
            DB::table('locations')->where('id', $existing->id)->update($losAngeles);
        } else {
            $losAngeles['created_at'] = now();
            DB::table('locations')->insert($losAngeles);
        }

        // Earlier releases used GROUP_B as a temporary default. Reclassify only scenario metadata
        // from each shipment's actual route; shipment IDs, dates, tracking, items and exceptions stay intact.
        $shipments = DB::table('shipments as s')
            ->leftJoin('locations as o', 'o.id', '=', 's.origin_id')
            ->leftJoin('locations as d', 'd.id', '=', 's.destination_id')
            ->select('s.id', 's.transport_mode', 's.scenario_group', 'o.country as origin_country', 'o.continent as origin_continent', 'd.country as destination_country', 'd.continent as destination_continent')
            ->get();

        $southEastAsia = ['indonesia', 'singapore', 'malaysia', 'thailand', 'philippines', 'vietnam', 'cambodia', 'laos', 'myanmar', 'brunei', 'timor-leste'];
        foreach ($shipments as $shipment) {
            $originCountry = strtolower(trim((string) $shipment->origin_country));
            $destinationCountry = strtolower(trim((string) $shipment->destination_country));
            $originContinent = (string) $shipment->origin_continent;
            $destinationContinent = (string) $shipment->destination_continent;

            $scenario = null;
            if ($shipment->transport_mode === 'LAND') {
                $scenario = 'REGIONAL';
            } elseif (in_array($originCountry, $southEastAsia, true) && $destinationContinent === 'Europe') {
                $scenario = 'GROUP_A';
            } elseif ($originContinent === 'Asia' && $destinationContinent === 'North America') {
                $scenario = 'GROUP_B';
            } elseif (in_array($originCountry, $southEastAsia, true) && $destinationCountry === 'australia') {
                $scenario = 'GROUP_C';
            }

            if ($scenario && $scenario !== $shipment->scenario_group) {
                DB::table('shipments')->where('id', $shipment->id)->update(['scenario_group' => $scenario]);
            }
        }
    }

    public function down(): void
    {
        // Intentionally retain Port of Los Angeles and route classifications: shipments may now reference them.
    }
};
