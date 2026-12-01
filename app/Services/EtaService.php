<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Carbon\CarbonInterface;

/**
 * Deterministic ETA / delay rules (no AI/ML).
 *  delay = max(0, ETA - expected arrival)   (ETA = actual arrival once delivered)
 *  0 < delay <= low_max => LOW ; <= medium_max => MEDIUM ; > medium_max => HIGH
 */
class EtaService
{
    /** @return array{hours: float, severity: ?Severity, reason: ?string} */
    public function calculate(CarbonInterface $expected, ?CarbonInterface $eta, ?string $scenarioGroup = null): array
    {
        if ($eta === null || $eta->lessThanOrEqualTo($expected)) {
            return ['hours' => 0.0, 'severity' => null, 'reason' => null];
        }

        $hours = round($expected->diffInMinutes($eta, true) / 60, 2);
        $scenario = $scenarioGroup ? config('cargotrace.scenarios.'.$scenarioGroup, []) : [];
        $low = (float) ($scenario['low_max'] ?? config('cargotrace.delay.low_max'));
        $threshold = (float) ($scenario['threshold_hours'] ?? config('cargotrace.delay.medium_max'));
        $severity = match (true) {
            $hours <= $low => Severity::Low,
            $hours <= $threshold => Severity::Medium,
            default => Severity::High,
        };
        $trigger = $hours >= $threshold ? 'reached' : 'not reached';

        $reason = sprintf(
            'ETA %s is %s h after expected arrival %s => %s (scenario trigger: %s h, %s; severity: LOW <= %s h, MEDIUM <= %s h, HIGH > %s h).',
            $eta->format('Y-m-d H:i'), $this->fmt($hours), $expected->format('Y-m-d H:i'),
            $severity->value, $this->fmt($threshold), $trigger, $this->fmt($low), $this->fmt($threshold), $this->fmt($threshold),
        );

        return ['hours' => $hours, 'severity' => $severity, 'reason' => $reason];
    }

    public function severityFor(float $hours, ?string $scenarioGroup = null): ?Severity
    {
        if ($hours <= 0) {
            return null;
        }

        $scenario = $scenarioGroup ? config('cargotrace.scenarios.'.$scenarioGroup, []) : [];
        $low = (float) ($scenario['low_max'] ?? config('cargotrace.delay.low_max'));
        $threshold = (float) ($scenario['threshold_hours'] ?? config('cargotrace.delay.medium_max'));
        return match (true) {
            $hours <= $low => Severity::Low,
            $hours <= $threshold => Severity::Medium,
            default => Severity::High,
        };
    }

    /** Recalculate and store delay columns on the shipment (does not save to DB). */
    public function apply(Shipment $shipment): Shipment
    {
        if ($shipment->status === ShipmentStatus::Cancelled) {
            $result = ['hours' => 0.0, 'severity' => null, 'reason' => null];
        } else {
            $eta = $shipment->status === ShipmentStatus::Delivered
                ? ($shipment->actual_arrival ?? $shipment->estimated_arrival)
                : $shipment->estimated_arrival;
            $result = $this->calculate($shipment->expected_arrival, $eta, $shipment->scenario_group ?? 'GROUP_B');
        }

        $shipment->delay_hours = $result['hours'];
        $shipment->delay_severity = $result['severity'];
        $shipment->delay_reason = $result['reason'];

        return $shipment;
    }

    private function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
