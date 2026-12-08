<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MasterDataAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_create_carriers_and_locations_via_api(): void
    {
        $body = ['name' => 'Test Line', 'code' => 'TST'];
        $loc = ['name' => 'Port Test', 'city' => 'Testville', 'country' => 'Testland', 'type' => 'PORT', 'latitude' => 1.2, 'longitude' => 103.8];

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->postJson('/api/carriers', $body)->assertForbidden();
        $this->postJson('/api/locations', $loc)->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->postJson('/api/carriers', $body)->assertCreated();
        $this->postJson('/api/carriers', $body)->assertStatus(422)->assertJsonValidationErrors('code'); // unique
        $this->postJson('/api/locations', $loc)->assertCreated();
        $this->postJson('/api/locations', array_merge($loc, ['latitude' => 200]))->assertStatus(422)->assertJsonValidationErrors('latitude');
        $this->getJson('/api/carriers')->assertOk();
        $this->getJson('/api/locations')->assertOk();
    }

    public function test_scenario_destinations_are_available_without_running_seeders(): void
    {
        $this->assertDatabaseHas('locations', [
            'name' => 'Port Botany', 'country' => 'Australia', 'continent' => 'Oceania',
        ]);
        $this->assertDatabaseHas('locations', [
            'name' => 'Port of Los Angeles', 'country' => 'United States', 'continent' => 'North America',
        ]);
    }

    public function test_dashboard_numbers_come_from_the_database(): void
    {
        Shipment::factory()->count(2)->status(ShipmentStatus::InTransit)->create();
        Shipment::factory()->status(ShipmentStatus::Delivered)->create(['delay_hours' => 0]);
        Shipment::factory()->status(ShipmentStatus::Delivered)->create(['scenario_group' => 'GROUP_A', 'delay_hours' => 8, 'delay_severity' => 'MEDIUM']);
        Shipment::factory()->status(ShipmentStatus::InTransit)->create(['delay_hours' => 30, 'delay_severity' => 'HIGH']);

        $d = app(DashboardService::class)->build(User::factory()->admin()->create());

        // Brief rule: any ETA later than expected arrival counts as delayed (8 h and 30 h shipments).
        $this->assertSame(5, $d['kpi']['total']);
        $this->assertSame(3, $d['kpi']['in_transit']);
        $this->assertSame(2, $d['kpi']['delivered']);
        $this->assertSame(2, $d['kpi']['delayed']);
        $this->assertSame(50.0, $d['kpi']['on_time_rate']);
        $this->assertSame(40.0, $d['kpi']['delay_rate']);
        $this->assertSame(3, $d['byStatus']['In Transit']);
        $this->assertCount(8, $d['weekly']);
        $this->assertSame(30.0, (float) $d['priority']->first()->delay_hours);
    }

    public function test_dashboard_is_scoped_for_customers(): void
    {
        $customer = User::factory()->customer()->create();
        Shipment::factory()->count(2)->create(['customer_id' => $customer->id]);
        Shipment::factory()->count(3)->create();

        $this->assertSame(2, app(DashboardService::class)->build($customer)['kpi']['total']);
    }

    public function test_notifications_are_private_to_their_owner(): void
    {
        $a = User::factory()->customer()->create();
        $b = User::factory()->customer()->create();
        $n = \App\Models\AppNotification::create(['user_id' => $a->id, 'type' => 'status', 'title' => 'Hi']);

        $this->actingAs($b)->post("/notifications/{$n->id}/read")->assertForbidden();
        $this->actingAs($a)->post("/notifications/{$n->id}/read")->assertRedirect();
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_geocoding_handles_service_failure_gracefully(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response('boom', 500)]);

        $this->actingAs(User::factory()->operator()->create())->getJson('/lookup/geocode?q=Singapore')
            ->assertOk()->assertJsonPath('ok', false)->assertJsonPath('results', []);
    }

    public function test_geocoding_maps_results_and_handles_empty_data(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*Singapore*' => \Illuminate\Support\Facades\Http::response(['results' => [['name' => 'Singapore', 'country' => 'Singapore', 'latitude' => 1.29, 'longitude' => 103.85]]]),
            '*' => \Illuminate\Support\Facades\Http::response([]),
        ]);
        $this->actingAs(User::factory()->operator()->create());

        $this->getJson('/lookup/geocode?q=Singapore')->assertOk()->assertJsonPath('results.0.latitude', 1.29);
        $this->getJson('/lookup/geocode?q=Nowhereville')->assertOk()->assertJsonPath('ok', true)->assertJsonPath('results', []);
    }

    public function test_weather_endpoint_survives_timeouts_and_respects_access(): void
    {
        \Illuminate\Support\Facades\Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('timeout'));
        $s = Shipment::factory()->create();
        $s->trackingEvents()->create(['event_type' => 'CREATED', 'occurred_at' => now(), 'location_name' => 'X', 'latitude' => 1, 'longitude' => 2]);

        $this->actingAs($s->customer)->getJson("/shipments/{$s->id}/weather")->assertOk()->assertJsonPath('ok', false);
        $this->actingAs(User::factory()->customer()->create())->getJson("/shipments/{$s->id}/weather")->assertForbidden();
    }
}
