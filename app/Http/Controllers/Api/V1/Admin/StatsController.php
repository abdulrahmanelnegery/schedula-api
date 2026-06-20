<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    public function index(): JsonResponse
    {
        $today = now()->toDateString();
        $weekStart = now()->startOfWeek()->toDateTimeString();
        $weekEnd = now()->endOfWeek()->toDateTimeString();
        $monthStart = now()->startOfMonth()->toDateTimeString();

        $todayCount = Appointment::whereDate('starts_at', $today)->count();

        $weekCount = Appointment::whereBetween('starts_at', [$weekStart, $weekEnd])->count();

        $weekRevenueCents = Appointment::whereBetween('starts_at', [$weekStart, $weekEnd])
            ->where('status', 'completed')
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->sum('services.price');

        $pendingCount = Appointment::where('status', 'pending')->count();

        $busiestEmployees = Employee::withCount([
            'appointments as month_appointments' => fn ($q) => $q->where('starts_at', '>=', $monthStart),
        ])
            ->orderByDesc('month_appointments')
            ->limit(3)
            ->get(['id', 'name', 'slug'])
            ->map(fn ($e) => [
                'id' => $e->id,
                'name' => $e->name,
                'appointment_count' => $e->month_appointments,
            ]);

        return response()->json([
            'today_count' => $todayCount,
            'this_week_count' => $weekCount,
            'this_week_revenue_cents' => (int) $weekRevenueCents,
            'pending_count' => $pendingCount,
            'busiest_employees_this_month' => $busiestEmployees,
        ]);
    }
}
