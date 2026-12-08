<?php

namespace Tests\Unit;

use App\Enums\Severity;
use App\Services\EtaService;
use Carbon\Carbon;
use Tests\TestCase;

class EtaServiceTest extends TestCase
{
    private function eta(): EtaService
    {
        return new EtaService;
    }

    public function test_no_delay_when_eta_is_not_after_expected_arrival(): void
    {
        $expected = Carbon::parse('2026-12-01 10:00');

        $same = $this->eta()->calculate($expected, $expected->copy());
        $early = $this->eta()->calculate($expected, $expected->copy()->subHours(5));
        $none = $this->eta()->calculate($expected, null);

        foreach ([$same, $early, $none] as $r) {
            $this->assertSame(0.0, $r['hours']);
            $this->assertNull($r['severity']);
            $this->assertNull($r['reason']);
        }
    }

    public function test_any_eta_after_expected_arrival_is_a_delay(): void
    {
        $expected = Carbon::parse('2026-12-01 10:00');
        $result = $this->eta()->calculate($expected, $expected->copy()->addMinutes(30), 'GROUP_A');

        $this->assertSame(0.5, $result['hours']);
        $this->assertSame(Severity::Low, $result['severity']);
    }

    public function test_severity_bands_follow_the_brief(): void
    {
        $e = $this->eta();

        $this->assertSame(Severity::Low, $e->severityFor(0.5));
        $this->assertSame(Severity::Low, $e->severityFor(6));
        $this->assertSame(Severity::Medium, $e->severityFor(6.01));
        $this->assertSame(Severity::Medium, $e->severityFor(24));
        $this->assertSame(Severity::High, $e->severityFor(24.01));
        $this->assertNull($e->severityFor(0));
    }

    public function test_severity_bands_are_configurable(): void
    {
        config(['cargotrace.delay.low_max' => 4, 'cargotrace.delay.medium_max' => 10]);
        $e = $this->eta();

        $this->assertSame(Severity::Low, $e->severityFor(4));
        $this->assertSame(Severity::Medium, $e->severityFor(10));
        $this->assertSame(Severity::High, $e->severityFor(10.01));
    }

    public function test_calculate_returns_hours_severity_and_reason_with_values_used(): void
    {
        $expected = Carbon::parse('2026-12-01 10:00');
        $result = $this->eta()->calculate($expected, $expected->copy()->addHours(30), 'GROUP_A');

        $this->assertSame(30.0, $result['hours']);
        $this->assertSame(Severity::High, $result['severity']);
        $this->assertStringContainsString('30 h after expected arrival', $result['reason']);
        $this->assertStringContainsString('HIGH', $result['reason']);
        $this->assertStringContainsString('group threshold: 12 h, reached', $result['reason']);
    }

    public function test_severity_is_the_same_for_every_group_while_thresholds_differ(): void
    {
        $e = $this->eta();

        foreach (['GROUP_A', 'GROUP_B', 'GROUP_C'] as $group) {
            $this->assertSame(Severity::Medium, $e->severityFor(13, $group));
            $this->assertSame(Severity::High, $e->severityFor(25, $group));
        }

        $this->assertSame(12.0, (float) config('cargotrace.scenarios.GROUP_A.threshold_hours'));
        $this->assertSame(18.0, (float) config('cargotrace.scenarios.GROUP_B.threshold_hours'));
        $this->assertSame(24.0, (float) config('cargotrace.scenarios.GROUP_C.threshold_hours'));
    }
}