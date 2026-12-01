<?php

namespace App\Services;

use App\Enums\ExceptionStatus;
use App\Enums\ShipmentStatus;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use Illuminate\Support\Carbon;

/** All dashboard numbers come from the database (scoped by role). */
class DashboardService
{
    public function __construct(private ShipmentService $shipments) {}

    public function build(User $user): array
    {
        $base = fn () => Shipment::query()->visibleTo($user);
        $total = $base()->count();
        $delivered = $base()->where('status', ShipmentStatus::Delivered->value)->count();
        $deliveredOnTime = $base()->where('status', ShipmentStatus::Delivered->value)->notDelayed()->count();
        $delayed = $base()->delayed()->count();

        $openExceptions = ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->visibleTo($user))
            ->where('status', '!=', ExceptionStatus::Resolved->value);

        $byStatus = [];
        foreach (ShipmentStatus::cases() as $s) {
            $byStatus[$s->label()] = $base()->where('status', $s->value)->count();
        }

        $byCarrier = $base()->selectRaw('carrier_id, count(*) as total')->groupBy('carrier_id')
            ->orderByDesc('total')->limit(5)->with('carrier:id,name')->get()
            ->map(fn ($r) => ['name' => $r->carrier->name, 'total' => (int) $r->total])->all();

        $priority = $base()->delayed()
            ->whereNotIn('status', [ShipmentStatus::Delivered->value, ShipmentStatus::Cancelled->value])
            ->with(['origin', 'destination', 'carrier', 'exceptions' => fn ($q) => $q->where('status', '!=', 'RESOLVED')])
            ->orderByDesc('delay_hours')->limit(7)->get();

        $active = $base()->whereIn('status', [ShipmentStatus::PickedUp->value, ShipmentStatus::InTransit->value])
            ->with(['origin', 'destination'])->limit(15)->get();

        $byScenario = [];
        foreach (config('cargotrace.scenarios', []) as $key => $scenario) {
            $group = $base()->where('scenario_group', $key);
            $groupTotal = (clone $group)->count();
            $groupDelivered = (clone $group)->where('status', ShipmentStatus::Delivered->value)->count();
            $groupOnTime = (clone $group)->where('status', ShipmentStatus::Delivered->value)->notDelayed()->count();
            $resolved = ShipmentException::query()
                ->whereHas('shipment', fn ($q) => $q->visibleTo($user)->where('scenario_group', $key))
                ->where('status', ExceptionStatus::Resolved->value)
                ->whereNotNull('resolved_at')->whereNotNull('detected_at')->get(['detected_at', 'resolved_at']);
            $resolutionHours = $resolved->isEmpty() ? null : round($resolved->avg(fn ($e) => $e->detected_at->diffInMinutes($e->resolved_at) / 60), 1);
            $byScenario[$key] = [
                'label' => $scenario['label'],
                'threshold' => $scenario['threshold_hours'],
                'kpi' => $scenario['kpi'],
                'total' => $groupTotal,
                'delayed' => (clone $group)->delayed()->count(),
                'on_time_rate' => $groupDelivered ? round($groupOnTime / $groupDelivered * 100, 1) : null,
                'avg_delay' => round((float) (clone $group)->delayed()->avg('delay_hours'), 1),
                'resolution_hours' => $resolutionHours,
            ];
        }

        return [
            'byScenario' => $byScenario,
            'kpi' => [
                'total' => $total,
                'in_transit' => $base()->where('status', ShipmentStatus::InTransit->value)->count(),
                'delivered' => $delivered,
                'delayed' => $delayed,
                'open_exceptions' => (clone $openExceptions)->count(),
                'high_exceptions' => (clone $openExceptions)->where('severity', 'HIGH')->count(),
                'on_time_rate' => $delivered ? round($deliveredOnTime / $delivered * 100, 1) : null,
                'delay_rate' => $total ? round($delayed / $total * 100, 1) : 0,
                'avg_delay' => round((float) $base()->delayed()->avg('delay_hours'), 1),
            ],
            'byStatus' => $byStatus,
            'byCarrier' => $byCarrier,
            'weekly' => $this->weekly($user),
            'priority' => $priority,
            'mapRoutes' => $active->map(fn (Shipment $s) => $this->shipments->mapPayload($s))->all(),
        ];
    }

    /** Delay & exception rate for the last 8 ISO weeks (by shipment creation week). */
    private function weekly(User $user): array
    {
        $start = now()->startOfWeek()->subWeeks(7);
        $shipments = Shipment::query()->visibleTo($user)->where('created_at', '>=', $start)
            ->withCount('exceptions')->get(['id', 'created_at', 'delay_hours', 'status', 'scenario_group']);

        $rows = [];
        for ($i = 0; $i < 8; $i++) {
            $from = (clone $start)->addWeeks($i);
            $to = (clone $from)->addWeek();
            $set = $shipments->filter(fn ($s) => $s->created_at >= $from && $s->created_at < $to);
            $n = max($set->count(), 1);
            $rows[] = [
                'label' => 'W'.$from->isoWeek(),
                'delay' => round($set->filter(fn (Shipment $shipment) => $shipment->isDelayed())->count() / $n * 100, 1),
                'exception' => round($set->where('exceptions_count', '>', 0)->count() / $n * 100, 1),
            ];
        }

        return $rows;
    }
}
