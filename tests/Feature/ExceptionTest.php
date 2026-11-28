<?php

namespace Tests\Feature;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExceptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_operator_reports_exception_which_appears_on_timeline_and_notifies(): void
    {
        $s = Shipment::factory()->status(ShipmentStatus::InTransit)->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'CUSTOMS_HOLD', 'severity' => 'HIGH', 'description' => 'Inspection'])
            ->assertCreated()->assertJsonPath('data.status', 'OPEN')->assertJsonPath('data.type', 'CUSTOMS_HOLD');

        $this->assertDatabaseHas('tracking_events', ['shipment_id' => $s->id, 'event_type' => 'EXCEPTION', 'is_exception' => true]);
        $this->assertDatabaseHas('notifications', ['user_id' => $s->customer_id, 'type' => 'exception']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exception.opened']);
    }

    public function test_exception_validation(): void
    {
        $s = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'NOPE', 'severity' => 'EXTREME'])
            ->assertStatus(422)->assertJsonValidationErrors(['type', 'severity']);
    }

    public function test_exception_lifecycle_and_resolution_time(): void
    {
        $ex = ShipmentException::create([
            'shipment_id' => Shipment::factory()->create()->id, 'type' => 'WEATHER_DELAY', 'severity' => 'LOW',
            'status' => ExceptionStatus::Open, 'detected_at' => now()->subHours(8),
        ]);
        Sanctum::actingAs(User::factory()->operator()->create());

        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'INVESTIGATING'])->assertOk()->assertJsonPath('data.status', 'INVESTIGATING');
        $this->assertNull($ex->fresh()->resolved_at);

        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'RESOLVED', 'resolution_note' => 'Weather cleared'])->assertOk();
        $this->assertNotNull($ex->fresh()->resolved_at);

        // terminal: cannot be reopened
        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'OPEN'])->assertStatus(422);
    }

    public function test_customer_can_view_but_not_manage_exceptions(): void
    {
        $customer = User::factory()->customer()->create();
        $s = Shipment::factory()->create(['customer_id' => $customer->id]);
        $ex = ShipmentException::create(['shipment_id' => $s->id, 'type' => 'DAMAGED', 'severity' => 'MEDIUM', 'status' => ExceptionStatus::Open, 'detected_at' => now()]);
        Sanctum::actingAs($customer);

        $this->getJson("/api/shipments/{$s->id}/exceptions")->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/shipments/{$s->id}/exceptions", ['type' => 'DAMAGED', 'severity' => 'LOW'])->assertForbidden();
        $this->patchJson("/api/exceptions/{$ex->id}", ['status' => 'RESOLVED'])->assertForbidden();
    }

    public function test_customer_cannot_read_exceptions_of_other_customers(): void
    {
        $other = Shipment::factory()->create();
        Sanctum::actingAs(User::factory()->customer()->create());

        $this->getJson("/api/shipments/{$other->id}/exceptions")->assertForbidden();
    }
}
