<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\DateRangeFilter;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $dateFilter = DateRangeFilter::parse($request);

        $query = ActivityLog::with('user')->latest();

        if ($dateFilter['valid']) {
            if ($dateFilter['start_date']) {
                $query->whereDate('created_at', '>=', $dateFilter['start_date']);
            }
            if ($dateFilter['end_date']) {
                $query->whereDate('created_at', '<=', $dateFilter['end_date']);
            }
        }

        if ($request->filled('user_id') && $request->user_id !== 'all') {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('module') && $request->module !== 'all') {
            $query->where('module', $request->module);
        }

        if ($request->filled('role') && in_array($request->role, [User::ROLE_ADMIN, User::ROLE_STAFF_LOGISTIC], true)) {
            $query->where('role', $request->role);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('description', 'like', "%{$q}%")
                    ->orWhere('action', 'like', "%{$q}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();
        $modules = ActivityLog::select('module')->distinct()->orderBy('module')->pluck('module');

        return view('admin.activity-logs', [
            'logs' => $logs,
            'users' => User::orderBy('first_name')->get(),
            'modules' => $modules,
            'dateFilter' => $dateFilter,
        ]);
    }
}

