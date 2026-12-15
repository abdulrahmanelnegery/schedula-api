<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

/**
 * Demo bookings so the admin dashboard and "my appointments" have data:
 * past ones (completed, no-show, canceled) and upcoming ones on weekdays.
 */
class AppointmentSeeder extends Seeder
{
    public function run(): void
    {
        if (Appointment::exists()) {
            return;
        }

        $customer = User::where('email', 'customer@demo.com')->first();
        $employees = Employee::with('services')->orderBy('id')->get();

        if ($employees->isEmpty()) {
            return;
        }

        $guests = [
            ['Omar Farouk', 'omar@example.com'],
            ['Mona Adel', 'mona@example.com'],
            ['Daniel Brooks', 'daniel@example.com'],
            ['Nour Said', 'nour@example.com'],
            ['Emma Clarke', 'emma@example.com'],
        ];

        // Each entry: weekday offset from today, hour, employee index, status.
        $plan = [
            [-6, 10, 0, 'completed'], [-6, 14, 1, 'completed'], [-5, 11, 2, 'no_show'],
            [-4, 9, 0, 'completed'], [-4, 15, 2, 'canceled'], [-3, 12, 1, 'completed'],
            [-2, 10, 2, 'completed'], [-1, 16, 0, 'completed'],
            [1, 9, 0, 'confirmed'], [1, 11, 1, 'pending'], [1, 14, 2, 'confirmed'],
            [2, 10, 2, 'pending'], [2, 13, 0, 'confirmed'], [3, 9, 1, 'confirmed'],
            [3, 15, 2, 'pending'], [4, 11, 0, 'pending'], [4, 16, 1, 'confirmed'],
            [5, 10, 2, 'pending'], [5, 12, 0, 'canceled'], [6, 14, 1, 'pending'],
        ];

        foreach ($plan as $i => [$offset, $hour, $employeeIndex, $status]) {
            $employee = $employees[$employeeIndex % $employees->count()];
            $service = $employee->services[$i % max(1, $employee->services->count())] ?? null;

            if (! $service) {
                continue;
            }

            $startsAt = $this->weekday($offset)->setTime($hour, 0);
            $forCustomer = $customer && $i % 4 === 0;
            [$name, $email] = $forCustomer ? [$customer->name, $customer->email] : $guests[$i % count($guests)];

            Appointment::create([
                'employee_id' => $employee->id,
                'service_id' => $service->id,
                'user_id' => $forCustomer ? $customer->id : null,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes($service->duration),
                'name' => $name,
                'email' => $email,
                'status' => $status,
                'canceled_at' => $status === 'canceled' ? $startsAt->copy()->subDay() : null,
            ]);
        }
    }

    /** The Nth weekday from today (negative for the past), skipping weekends. */
    private function weekday(int $offset): Carbon
    {
        $date = now()->startOfDay();
        $step = $offset < 0 ? -1 : 1;

        for ($moved = 0; $moved < abs($offset);) {
            $date->addDays($step);
            if (! $date->isWeekend()) {
                $moved++;
            }
        }

        return $date;
    }
}
