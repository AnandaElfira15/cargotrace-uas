<?php

namespace Tests\Unit;

use App\Enums\ShipmentStatus as S;
use PHPUnit\Framework\TestCase;

class ShipmentStatusTest extends TestCase
{
    public function test_valid_forward_transitions(): void
    {
        $this->assertTrue(S::Created->canTransitionTo(S::Booked));
        $this->assertTrue(S::Booked->canTransitionTo(S::PickedUp));
        $this->assertTrue(S::PickedUp->canTransitionTo(S::InTransit));
        $this->assertTrue(S::InTransit->canTransitionTo(S::Delivered));
    }

    public function test_invalid_and_backward_transitions_are_rejected(): void
    {
        $this->assertFalse(S::Created->canTransitionTo(S::Delivered));
        $this->assertFalse(S::InTransit->canTransitionTo(S::Booked));
        $this->assertFalse(S::InTransit->canTransitionTo(S::Cancelled));
        $this->assertFalse(S::Delivered->canTransitionTo(S::Created));
    }

    public function test_terminal_statuses_have_no_exits(): void
    {
        $this->assertTrue(S::Delivered->isTerminal());
        $this->assertTrue(S::Cancelled->isTerminal());
        $this->assertSame([], S::Delivered->allowedTransitions());
        $this->assertFalse(S::InTransit->isTerminal());
    }
}
