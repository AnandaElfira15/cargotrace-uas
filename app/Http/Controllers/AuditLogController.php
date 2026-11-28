<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user:id,name')
            ->when($request->query('action'), fn ($q, $v) => $q->where('action', 'like', "{$v}%"))
            ->when($request->query('entity'), fn ($q, $v) => $q->where('entity_type', $v))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('audit.index', [
            'logs' => $logs, 'f' => $request->all(),
            'entities' => AuditLog::select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }
}
