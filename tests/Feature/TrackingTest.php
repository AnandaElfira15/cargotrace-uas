<?php

namespace Tests\Feature;

use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TrackingTest extends TestCase
{
    use RefreshDatabase;

    private function event(Shipment $s, string $type, $at = null, array $extra = [])
    {
        return $this->postJson("/api/shipments/{$s->id}/tracking", array_merge([
            'event_type' => $type,
            'occurred_at' => ($at ?? now()->subMinute())->toDateTimeString(),
            'location_name' => 'Somewhere', 'latitude' => 1.5, 'longitude' => 103.8,
        ], $extra));
    }

    public function test_full_valid_lifecycle_keeps_every_event(): void
    {
        $s = Shipment::factory()->create(['expected_arrival' => now()->addDays(10), 'estimated_arrival' => now()->addDays(10)]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'BOOKED', now()->subHours(5))->assertCreated();
        $this->event($s, 'PICKED_UP', now()->subHours(4))->assertCreated();
        $this->event($s, 'IN_TRANSIT', now()->subHours(3))->assertCreated();
        $this->event($s, 'CHECKPOINT', now()->subHours(2))->assertCreated();
        $this->event($s, 'DELIVERED', now()->subHour())->assertCreated();

        $s->refresh();
        $this->assertSame(ShipmentStatus::Delivered, $s->status);
        $this->assertNotNull($s->actual_arrival);
        $this->assertCount(5, $s->trackingEvents); // history never overwritten

        $timeline = $this->getJson("/api/shipments/{$s->id}/tracking")->assertOk()->json('data');
        $this->assertSame(['BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'CHECKPOINT', 'DELIVERED'], array_column($timeline, 'event_type'));
    }

    public function test_invalid_status_transition_is_rejected(): void
    {
        $s = Shipment::factory()->create(); // CREATED
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'DELIVERED')->assertStatus(422)->assertJsonValidationErrors('event_type');
        $this->event($s, 'IN_TRANSIT')->assertStatus(422);
        $this->assertSame(ShipmentStatus::Created, $s->fresh()->status);
        $this->assertDatabaseCount('tracking_events', 0);
    }

    public function test_cannot_go_backwards_or_continue_after_terminal_status(): void
    {
        $transit = Shipment::factory()->status(ShipmentStatus::InTransit)->create();
        $delivered = Shipment::factory()->status(ShipmentStatus::Delivered)->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($transit, 'BOOKED')->assertStatus(422);
        $this->event($delivered, 'CREATED')->assertStatus(422);
        $this->event($delivered, 'CHECKPOINT')->assertStatus(422);
        $this->event($delivered, 'BOOKED')->assertStatus(422);
    }

    public function test_checkpoint_requires_picked_up_or_in_transit(): void
    {
        $s = Shipment::factory()->status(ShipmentStatus::Booked)->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'CHECKPOINT')->assertStatus(422);
    }

    public function test_event_time_must_follow_previous_event_and_not_be_in_the_future(): void
    {
        $s = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'BOOKED', now()->subHours(2))->assertCreated();
        $this->event($s, 'PICKED_UP', now()->subHours(6))->assertStatus(422)->assertJsonValidationErrors('occurred_at');
        $this->event($s, 'PICKED_UP', now()->addDays(2))->assertStatus(422)->assertJsonValidationErrors('occurred_at');
    }

    public function test_validation_of_event_payload(): void
    {
        $s = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$s->id}/tracking", [])->assertStatus(422)->assertJsonValidationErrors(['event_type', 'occurred_at']);
        $this->event($s, 'BOOKED', null, ['latitude' => 120])->assertStatus(422)->assertJsonValidationErrors('latitude');
        $this->event($s, 'EXCEPTION')->assertStatus(422)->assertJsonValidationErrors('event_type'); // only via exceptions API
    }

    public function test_customer_cannot_add_tracking_events(): void
    {
        $customer = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $customer->id]);
        Sanctum::actingAs($customer);

        $this->event($s, 'BOOKED')->assertForbidden();
        $this->actingAs($customer)->post("/shipments/{$s->id}/tracking", ['event_type' => 'BOOKED', 'occurred_at' => now()->toDateTimeString()])->assertForbidden();
    }

    public function test_new_eta_triggers_delay_rule_and_notifies_customer(): void
    {
        config(['cargotrace.delay.low_max' => 6, 'cargotrace.delay.medium_max' => 24]);
        $expected = now()->addDays(10)->startOfMinute();
        $s = Shipment::factory()->status(ShipmentStatus::InTransit)->create(['expected_arrival' => $expected, 'estimated_arrival' => $expected]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'CHECKPOINT', null, ['estimated_arrival' => $expected->copy()->addHours(30)->toDateTimeString()])->assertCreated();

        $s->refresh();
        $this->assertEquals(30.0, $s->delay_hours);
        $this->assertSame('HIGH', $s->delay_severity->value);
        $this->assertStringContainsString('HIGH', $s->delay_reason);
        $this->assertDatabaseHas('notifications', ['user_id' => $s->customer_id, 'type' => 'delay']);

        // ETA recovers -> delay cleared
        $this->event($s, 'CHECKPOINT', now(), ['estimated_arrival' => $expected->toDateTimeString()])->assertCreated();
        $this->assertEquals(0.0, $s->fresh()->delay_hours);
        $this->assertNull($s->fresh()->delay_severity);
    }

    public function test_delay_notification_waits_until_the_scenario_threshold_is_reached(): void
    {
        $expected = now()->addDays(10)->startOfMinute();
        $shipment = Shipment::factory()->status(ShipmentStatus::InTransit)->create([
            'scenario_group' => 'GROUP_B',
            'expected_arrival' => $expected,
            'estimated_arrival' => $expected,
        ]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($shipment, 'CHECKPOINT', now()->subMinute(), [
            'estimated_arrival' => $expected->copy()->addHours(17)->toDateTimeString(),
        ])->assertCreated();
        $this->assertEquals(17.0, $shipment->fresh()->delay_hours);
        $this->assertFalse($shipment->fresh()->isDelayed());
        $this->assertDatabaseMissing('notifications', ['user_id' => $shipment->customer_id, 'type' => 'delay']);

        $this->event($shipment, 'CHECKPOINT', now(), [
            'estimated_arrival' => $expected->copy()->addHours(18)->toDateTimeString(),
        ])->assertCreated();
        $this->assertTrue($shipment->fresh()->isDelayed());
        $this->assertDatabaseHas('notifications', ['user_id' => $shipment->customer_id, 'type' => 'delay']);
    }

    public function test_current_location_comes_from_latest_event_with_coordinates(): void
    {
        $s = Shipment::factory()->status(ShipmentStatus::PickedUp)->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->event($s, 'IN_TRANSIT', now()->subHours(3), ['location_name' => 'Origin', 'latitude' => 1, 'longitude' => 103])->assertCreated();
        $this->event($s, 'CHECKPOINT', now()->subHours(1), ['location_name' => 'Colombo', 'latitude' => 6.9, 'longitude' => 79.8])->assertCreated();

        $this->assertSame('Colombo', $s->fresh()->currentLocationEvent()->location_name);
    }
}
