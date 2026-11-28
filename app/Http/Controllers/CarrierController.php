<?php

namespace App\Http\Controllers;

use App\Http\Requests\CarrierRequest;
use App\Models\Carrier;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function index(Request $request)
    {
        $carriers = Carrier::withCount('shipments')
            ->when($request->query('q'), fn ($q, $v) => $q->where('name', 'like', "%{$v}%")->orWhere('code', 'like', "%{$v}%"))
            ->orderBy('name')->paginate(config('cargotrace.per_page'))->withQueryString();

        return view('carriers.index', ['carriers' => $carriers, 'edit' => $request->query('edit') ? Carrier::find($request->query('edit')) : null]);
    }

    public function store(CarrierRequest $request, AuditService $audit): RedirectResponse
    {
        $carrier = Carrier::create(['is_active' => $request->boolean('is_active', true)] + $request->validated() + ['transport_mode' => 'SEA']);
        $audit->log($request->user(), 'carrier.created', $carrier, null, $carrier->only(['name', 'code']));

        return redirect()->route('carriers.index')->with('success', 'Carrier created.');
    }

    public function update(CarrierRequest $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        $old = $carrier->only(['name', 'code', 'is_active']);
        $carrier->update(['is_active' => $request->boolean('is_active')] + $request->validated());
        $audit->log($request->user(), 'carrier.updated', $carrier, $old, $carrier->only(['name', 'code', 'is_active']));

        return redirect()->route('carriers.index')->with('success', 'Carrier updated.');
    }

    public function destroy(Request $request, Carrier $carrier, AuditService $audit): RedirectResponse
    {
        abort_unless($request->user()->isAdmin(), 403);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => 'This carrier still has shipments. Deactivate it instead.']);
        }
        $audit->log($request->user(), 'carrier.deleted', $carrier, $carrier->only(['name', 'code']));
        $carrier->delete();

        return redirect()->route('carriers.index')->with('success', 'Carrier deleted.');
    }
}
