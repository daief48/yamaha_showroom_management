<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['user_id' => 'nullable|integer', 'action' => 'nullable|string|max:60', 'subject' => 'nullable|string|max:60', 'from' => 'nullable|date', 'to' => 'nullable|date']);
        $logs = AuditLog::query()->with('user')
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->action, fn ($q, $v) => $q->where('action', 'like', "%$v%"))
            ->when($request->subject, fn ($q, $v) => $q->where('subject_type', 'like', "%$v%"))
            ->when($request->from, fn ($q, $v) => $q->where('created_at', '>=', \Carbon\Carbon::parse($v)->startOfDay()))
            ->when($request->to, fn ($q, $v) => $q->where('created_at', '<=', \Carbon\Carbon::parse($v)->endOfDay()))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'users' => User::whereIn('id', AuditLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))->orderBy('name')->get(['id', 'name']),
            'subjects' => AuditLog::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type'),
        ]);
    }
}
