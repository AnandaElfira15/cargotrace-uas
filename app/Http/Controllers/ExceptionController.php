<?php

namespace App\Http\Controllers;

use App\Enums\ExceptionStatus;
use App\Enums\ExceptionType;
use App\Enums\Severity;
use App\Http\Requests\ExceptionRequest;
use App\Http\Requests\ExceptionUpdateRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ExceptionController extends Controller
{
    public function __construct(private ExceptionService $service) {}

    public function index(Request $request)
    {
        $exceptions = ShipmentException::query()
            ->whereHas('shipment', fn ($q) => $q->visibleTo($request->user()))
            ->with('shipment:id,shipment_number')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('severity'), fn ($q, $v) => $q->where('severity', $v))
            ->when($request->query('type'), fn ($q, $v) => $q->where('type', $v))
            ->orderByRaw("case status when 'OPEN' then 0 when 'INVESTIGATING' then 1 else 2 end")
            ->orderByDesc('detected_at')
            ->paginate(config('cargotrace.per_page'))->withQueryString();

        return view('exceptions.index', [
            'exceptions' => $exceptions, 'f' => $request->all(),
            'statuses' => ExceptionStatus::cases(), 'severities' => Severity::cases(), 'types' => ExceptionType::cases(),
        ]);
    }

    public function store(ExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->service->open($shipment, $request->validated(), $request->user());

        return redirect()->to(route('shipments.show', $shipment).'#exceptions')->with('success', 'Exception reported.');
    }

    public function update(ExceptionUpdateRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->service->update($exception, $request->validated(), $request->user());

        return back()->with('success', 'Exception updated.');
    }
}
