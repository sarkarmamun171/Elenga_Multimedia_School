<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;

class DashboardController extends Controller
{
    // GET /api/super-admin/dashboard
    public function index()
    {
        $counts = User::selectRaw('role, count(*) as total')
            ->groupBy('role')
            ->pluck('total', 'role');

        $recent = ActivityLog::with('user:id,name')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($log) => [
                'id'          => $log->id,
                'icon'        => $log->icon,
                'description' => $log->description,
                'by'          => $log->user?->name,
                'time'        => $log->created_at->diffForHumans(),
            ]);

        return response()->json([
            'message'  => 'Super Admin Dashboard',
            'stats'    => [
                'total'    => User::count(),
                'active'   => User::where('is_active', true)->count(),
                'inactive' => User::where('is_active', false)->count(),
                'by_role'  => $counts,
            ],
            'activity' => $recent,
        ]);
    }

    // GET /api/super-admin/activity-logs (পূর্ণ তালিকা, page সহ)
    public function logs()
    {
        return ActivityLog::with('user:id,name')->latest()->paginate(20);
    }
}