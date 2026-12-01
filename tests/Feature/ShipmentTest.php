<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge([
            'scenario_group' => 'GROUP_B',
            'customer_id' => User::factory()->customer()->create()->id,
            'carrier_id' => Carrier::factory()->create()->id,
            'origin_id' => Location::factory()->create()->id,
            'destination_id' => Location::factory()->create()->id,
            'cargo_type' => 'Electronics',
            'weight_kg' => 1200.5,
            'volume_cbm' => 14.2,
            'expected_departure' => now()->addDays(2)->toDateTimeString(),
            'expected_arrival' => now()->addDays(25)->toDateTimeString(),
            'items' => [['description' => 'LED panels', 'quantity' => 10, 'weight_kg' => 100]],
        ], $override);
    }

    public function test_operator_can_create_shipment_and_initial_event_is_recorded(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $res = $this->postJson('/api/shipments', $this->payload())->assertCreated()
            ->assertJsonPath('data.status', 'CREATED')->assertJsonPath('data.delay.is_delayed', false);

        $this->assertMatchesRegularExpression('/^CT-\d{4}-\d{4}$/', $res->json('data.shipment_number'));
        $this->assertDatabaseHas('tracking_events', ['event_type' => 'CREATED', 'shipment_id' => $res->json('data.id')]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'shipment.created']);
        $this->assertDatabaseCount('shipment_items', 1);
    }

    public function test_scenario_threshold_is_the_delay_trigger_boundary(): void
    {
        $a = Shipment::factory()->create(['scenario_group' => 'GROUP_A', 'delay_hours' => 11.99]);
        $b = Shipment::factory()->create(['scenario_group' => 'GROUP_B', 'delay_hours' => 17.99]);
        $c = Shipment::factory()->create(['scenario_group' => 'GROUP_C', 'delay_hours' => 23.99]);
        $aTriggered = Shipment::factory()->create(['scenario_group' => 'GROUP_A', 'delay_hours' => 12]);
        $bTriggered = Shipment::factory()->create(['scenario_group' => 'GROUP_B', 'delay_hours' => 18]);
        $cTriggered = Shipment::factory()->create(['scenario_group' => 'GROUP_C', 'delay_hours' => 24]);

        $this->assertFalse($a->isDelayed());
        $this->assertFalse($b->isDelayed());
        $this->assertFalse($c->isDelayed());
        $this->assertTrue($aTriggered->isDelayed());
        $this->assertTrue($bTriggered->isDelayed());
        $this->assertTrue($cTriggered->isDelayed());
        $this->assertSame(3, Shipment::query()->delayed()->count());
        $this->assertSame(3, Shipment::query()->notDelayed()->count());
    }

    public function test_all_three_scenario_routes_are_supported_and_validated(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $routes = [
            ['GROUP_A', ['country' => 'Indonesia', 'continent' => 'Asia'], ['country' => 'Germany', 'continent' => 'Europe']],
            ['GROUP_B', ['country' => 'Singapore', 'continent' => 'Asia'], ['country' => 'United States', 'continent' => 'North America']],
            ['GROUP_C', ['country' => 'Malaysia', 'continent' => 'Asia'], ['country' => 'Australia', 'continent' => 'Oceania']],
        ];

        foreach ($routes as [$scenario, $originData, $destinationData]) {
            $origin = Location::factory()->create($originData);
            $destination = Location::factory()->create($destinationData);
            $this->postJson('/api/shipments', $this->payload([
                'scenario_group' => $scenario,
                'origin_id' => $origin->id,
                'destination_id' => $destination->id,
            ]))->assertCreated()->assertJsonPath('data.scenario_group', $scenario);
        }

        $asiaOrigin = Location::factory()->create(['country' => 'Indonesia', 'continent' => 'Asia']);
        $europeDestination = Location::factory()->create(['country' => 'Germany', 'continent' => 'Europe']);
        $this->postJson('/api/shipments', $this->payload([
            'scenario_group' => 'GROUP_B',
            'origin_id' => $asiaOrigin->id,
            'destination_id' => $europeDestination->id,
        ]))->assertStatus(422)->assertJsonValidationErrors('destination_id');
        $this->postJson('/api/shipments', $this->payload(['scenario_group' => 'GROUP_C', 'transport_mode' => 'LAND']))
            ->assertStatus(422)->assertJsonValidationErrors('transport_mode');
    }

    public function test_carrier_must_match_the_transport_mode(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $air = Carrier::factory()->create(['transport_mode' => 'AIR']);

        // default mode is SEA, an air carrier does not fit
        $this->postJson('/api/shipments', $this->payload(['carrier_id' => $air->id]))
            ->assertStatus(422)->assertJsonValidationErrors('carrier_id');

        $this->postJson('/api/shipments', $this->payload(['carrier_id' => $air->id, 'transport_mode' => 'AIR']))
            ->assertCreated()->assertJsonPath('data.transport_mode', 'AIR');

        $this->getJson('/api/shipments?transport_mode=AIR')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?transport_mode=LAND')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_unknown_transport_mode_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson('/api/shipments', $this->payload(['transport_mode' => 'ROCKET']))
            ->assertStatus(422)->assertJsonValidationErrors('transport_mode');
    }

    public function test_validation_rejects_bad_data_with_422(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $loc = Location::factory()->create();

        $this->postJson('/api/shipments', $this->payload([
            'origin_id' => $loc->id, 'destination_id' => $loc->id, // same place
            'weight_kg' => -5,
            'expected_arrival' => now()->subDay()->toDateTimeString(), // before departure
        ]))->assertStatus(422)->assertJsonValidationErrors(['origin_id', 'weight_kg', 'expected_arrival']);

        $this->postJson('/api/shipments', [])->assertStatus(422)->assertJsonValidationErrors(['customer_id', 'carrier_id', 'cargo_type']);
    }

    public function test_status_cannot_be_mass_assigned_on_create_or_update(): void
    {
        Sanctum::actingAs(User::factory()->operator()->create());
        $created = $this->postJson('/api/shipments', $this->payload(['status' => 'DELIVERED']))->assertCreated();
        $this->assertSame('CREATED', $created->json('data.status'));

        $this->putJson('/api/shipments/'.$created->json('data.id'), $this->payload(['status' => 'DELIVERED']))->assertOk();
        $this->assertSame('CREATED', Shipment::first()->status->value);
    }

    public function test_customer_cannot_create_update_or_delete_shipments(): void
    {
        $customer = User::factory()->customer()->create();
        $shipment = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($customer);

        $this->postJson('/api/shipments', $this->payload())->assertForbidden();
        $this->putJson('/api/shipments/'.$shipment->id, $this->payload())->assertForbidden();
        $this->deleteJson('/api/shipments/'.$shipment->id)->assertForbidden();
        $this->actingAs($customer)->get('/shipments/create')->assertForbidden(); // web too, not only hidden buttons
    }

    public function test_customer_sees_only_their_own_shipments(): void
    {
        $mine = User::factory()->customer()->create();
        $mineShipment = Shipment::factory()->create(['customer_id' => $mine->id]);
        $other = Shipment::factory()->create();
        Sanctum::actingAs($mine);

        $ids = collect($this->getJson('/api/shipments')->assertOk()->json('data'))->pluck('id');
        $this->assertTrue($ids->contains($mineShipment->id));
        $this->assertFalse($ids->contains($other->id));

        $this->getJson('/api/shipments/'.$mineShipment->id)->assertOk();
        $this->getJson('/api/shipments/'.$other->id)->assertForbidden();
        $this->getJson('/api/shipments/'.$other->id.'/tracking')->assertForbidden();
    }

    public function test_unknown_shipment_returns_404_json(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->getJson('/api/shipments/99999')->assertNotFound()->assertExactJson(['message' => 'Resource not found.']);
    }

    public function test_only_admin_can_delete_and_only_created_or_cancelled(): void
    {
        $shipment = Shipment::factory()->create();
        $transit = Shipment::factory()->status(ShipmentStatus::InTransit)->create();

        Sanctum::actingAs(User::factory()->operator()->create());
        $this->deleteJson('/api/shipments/'.$shipment->id)->assertForbidden();

        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson('/api/shipments/'.$transit->id)->assertStatus(422);
        $this->deleteJson('/api/shipments/'.$shipment->id)->assertOk();
        $this->assertDatabaseMissing('shipments', ['id' => $shipment->id]);
    }

    public function test_search_filter_sort_and_pagination_work_on_the_server(): void
    {
        $carrier = Carrier::factory()->create();
        Shipment::factory()->count(5)->create(['carrier_id' => $carrier->id, 'status' => ShipmentStatus::InTransit]);
        Shipment::factory()->count(3)->create();
        $target = Shipment::factory()->create(['shipment_number' => 'CT-9999-0001', 'delay_hours' => 18, 'delay_severity' => 'MEDIUM']);
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->getJson('/api/shipments?q=9999-0001')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/shipments?carrier_id='.$carrier->id.'&status=IN_TRANSIT')->assertOk()->assertJsonCount(5, 'data');
        $this->getJson('/api/shipments?delayed=yes')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $target->id);

        $page = $this->getJson('/api/shipments?per_page=4&page=2&sort=shipment_number&dir=asc')->assertOk();
        $page->assertJsonCount(4, 'data')->assertJsonPath('meta.current_page', 2)->assertJsonPath('meta.total', 9);
    }

    public function test_web_pages_render_for_each_role(): void
    {
        $shipment = Shipment::factory()->create();

        $this->actingAs(User::factory()->admin()->create());
        foreach (['/dashboard', '/shipments', '/shipments/create', "/shipments/{$shipment->id}", "/shipments/{$shipment->id}/edit", '/tracking', '/map', '/exceptions', '/carriers', '/locations', '/users', '/audit-logs', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->actingAs($shipment->customer);
        foreach (['/dashboard', '/shipments', "/shipments/{$shipment->id}", '/tracking', '/map', '/exceptions', '/notifications'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/carriers', '/locations', '/users', '/audit-logs'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
