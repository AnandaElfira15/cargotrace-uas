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

    public function test_severity_bands_follow_the_documented_rule(): void
    {
        config(['cargotrace.delay.low_max' => 6, 'cargotrace.delay.medium_max' => 24]);
        $e = $this->eta();

        $this->assertSame(Severity::Low, $e->severityFor(0.5));
        $this->assertSame(Severity::Low, $e->severityFor(6));
        $this->assertSame(Severity::Medium, $e->severityFor(6.01));
        $this->assertSame(Severity::Medium, $e->severityFor(24));
        $this->assertSame(Severity::High, $e->severityFor(24.01));
        $this->assertNull($e->severityFor(0));
    }

    public function test_calculate_returns_hours_severity_and_reason_with_values_used(): void
    {
        $expected = Carbon::parse('2026-12-01 10:00');
        $result = $this->eta()->calculate($expected, $expected->copy()->addHours(30));

        $this->assertSame(30.0, $result['hours']);
        $this->assertSame(Severity::High, $result['severity']);
        $this->assertStringContainsString('30 h after expected arrival', $result['reason']);
        $this->assertStringContainsString('HIGH', $result['reason']);
    }

    public function test_thresholds_are_configurable_per_group(): void
    {
        config(['cargotrace.delay.low_max' => 12, 'cargotrace.delay.medium_max' => 18]);

        $this->assertSame(Severity::Low, $this->eta()->severityFor(10));
        $this->assertSame(Severity::Medium, $this->eta()->severityFor(15));
        $this->assertSame(Severity::High, $this->eta()->severityFor(19));
    }
}
