<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * Read-only view of audit_logs (BUGFIX_PLAN Phase 6). Admins only, via the
 * "audit.view" ability in config/permissions.php.
 */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'type' => 'nullable|string|max:150',
            'event' => 'nullable|in:created,updated,deleted',
            'user' => 'nullable|string|max:150',
            'record' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $query = AuditLog::query()->latest('id');

        if ($request->filled('type')) $query->where('auditable_type', $request->type);
        if ($request->filled('event')) $query->where('event', $request->event);
        if ($request->filled('record')) $query->where('auditable_id', $request->record);
        if ($request->filled('user')) $query->where('user_name', 'like', '%' . $request->user . '%');
        if ($request->filled('from')) $query->whereDate('created_at', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('created_at', '<=', $request->to);

        $logs = $query->paginate(50)->withQueryString();
        $types = config('audit.labels', []);

        return view('audit.index', compact('logs', 'types'));
    }
}
