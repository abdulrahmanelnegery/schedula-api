<?php

namespace App\Domain\Reporting\Queries;

use App\Domain\Booking\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Employee;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Read-only figures for the admin dashboard. Reporting only reads booking
 * data; it never changes it.
 */
class DashboardStats
{
    /**
     * @return array{today_count: int, this_week_count: int, this_week_revenue_cents: int, pending_count: int, busiest_employees_this_month: Collection<int, array{id: int, name: string, appointment_count: int}>}
     */
    public function get(): array
    {
        $week = [now()->startOfWeek(), now()->endOfWeek()];

        return [
            'today_count' => Appointment::whereDate('starts_at', now()->toDateString())->count(),
            'this_week_count' => Appointment::whereBetween('starts_at', $week)->count(),
            'this_week_revenue_cents' => $this->revenueCents($week),
            'pending_count' => Appointment::where('status', AppointmentStatus::Pending)->count(),
            'busiest_employees_this_month' => $this->busiestEmployeesThisMonth(),
        ];
    }

    /**
     * Revenue counts completed appointments only.
     *
     * @param  array{0: CarbonInterface, 1: CarbonInterface}  $range
     */
    private function revenueCents(array $range): int
    {
        return (int) Appointment::whereBetween('starts_at', $range)
            ->where('status', AppointmentStatus::Completed)
            ->join('services', 'appointments.service_id', '=', 'services.id')
            ->sum('services.price');
    }

    private function busiestEmployeesThisMonth(int $limit = 3)
    {
        return Employee::withCount([
            'appointments as month_appointments' => fn ($query) => $query->where('starts_at', '>=', now()->startOfMonth()),
        ])
            ->orderByDesc('month_appointments')
            ->limit($limit)
            ->get(['id', 'name'])
            ->map(fn (Employee $employee) => [
                'id' => $employee->id,
                'name' => $employee->name,
                'appointment_count' => $employee->month_appointments,
            ]);
    }
}
