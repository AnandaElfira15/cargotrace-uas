<?php

namespace App\Services;

use App\Enums\Severity;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use Carbon\CarbonInterface;

/**
 * Deterministic ETA / delay rules (no AI/ML), following the project brief.
 *  delay = max(0, ETA - expected arrival)   (ETA = actual arrival once delivered)
 *  delay > 0 => delayed
 *  0 < delay <= 6 h => LOW ; > 6 h and <= 24 h => MEDIUM ; > 24 h => HIGH
 * The group threshold (12/18/24 h) is a per-shipment parameter reported alongside the delay.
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
        $severity = $this->severityFor($hours);
        $low = $this->lowMax();
        $high = $this->mediumMax();

        $groupThreshold = $scenarioGroup
            ? config('cargotrace.scenarios.'.$scenarioGroup.'.threshold_hours')
            : null;
        $thresholdNote = $groupThreshold !== null
            ? sprintf('; group threshold: %s h, %s', $this->fmt((float) $groupThreshold), $hours >= (float) $groupThreshold ? 'reached' : 'not reached')
            : '';

        $reason = sprintf(
            'ETA %s is %s h after expected arrival %s => delayed, %s (severity: LOW <= %s h, MEDIUM <= %s h, HIGH > %s h%s).',
            $eta->format('Y-m-d H:i'), $this->fmt($hours), $expected->format('Y-m-d H:i'),
            $severity->value, $this->fmt($low), $this->fmt($high), $this->fmt($high), $thresholdNote,
        );

        return ['hours' => $hours, 'severity' => $severity, 'reason' => $reason];
    }

    /** $scenarioGroup is accepted for backward compatibility; severity bands are the same for every group. */
    public function severityFor(float $hours, ?string $scenarioGroup = null): ?Severity
    {
        if ($hours <= 0) {
            return null;
        }

        return match (true) {
            $hours <= $this->lowMax() => Severity::Low,
            $hours <= $this->mediumMax() => Severity::Medium,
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

    private function lowMax(): float
    {
        return (float) config('cargotrace.delay.low_max', 6);
    }

    private function mediumMax(): float
    {
        return (float) config('cargotrace.delay.medium_max', 24);
    }

    private function fmt(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}