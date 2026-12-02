<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::query()
            ->when($request->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($request->action, fn ($q, $v) => $q->where('action', $v))
            ->when($request->subject_type, fn ($q, $v) => $q->where('subject_type', $v))
            ->when($request->from, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('subject_label', 'like', "%$s%")
                ->orWhere('description', 'like', "%$s%")->orWhere('user_name', 'like', "%$s%")->orWhere('ip_address', 'like', "%$s%")))
            ->latest('id')
            ->paginate(50)->withQueryString();

        $users = User::orderBy('name')->get(['id', 'name']);

        return view('logs.index', compact('logs', 'users'));
    }

    public function show(ActivityLog $log)
    {
        return view('logs.show', compact('log'));
    }
}
