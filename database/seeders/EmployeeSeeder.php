<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $allServiceIds = Service::pluck('id')->toArray();

        $employees = [
            ['name' => 'Sarah Johnson', 'services' => [0, 1, 3, 4]],
            ['name' => 'James Carter', 'services' => [0, 2]],
            ['name' => 'Leila Hassan', 'services' => [0, 1, 2, 3, 4]],
        ];

        foreach ($employees as $data) {
            $employee = Employee::firstOrCreate(
                ['slug' => Str::slug($data['name'])],
                ['name' => $data['name'], 'profile_photo_url' => null]
            );

            $serviceIds = array_map(fn ($i) => $allServiceIds[$i] ?? null, $data['services']);
            $employee->services()->sync(array_filter($serviceIds));

            // Working schedule: Mon–Fri 9am–6pm, Sat 10am–4pm
            if (!$employee->schedules()->exists()) {
                Schedule::create([
                    'employee_id'        => $employee->id,
                    'starts_at'          => now()->startOfYear()->toDateString(),
                    'ends_at'            => now()->endOfYear()->toDateString(),
                    'monday_starts_at'   => '09:00',
                    'monday_ends_at'     => '18:00',
                    'tuesday_starts_at'  => '09:00',
                    'tuesday_ends_at'    => '18:00',
                    'wednesday_starts_at' => '09:00',
                    'wednesday_ends_at'  => '18:00',
                    'thursday_starts_at' => '09:00',
                    'thursday_ends_at'   => '18:00',
                    'friday_starts_at'   => '09:00',
                    'friday_ends_at'     => '18:00',
                    'saturday_starts_at' => '10:00',
                    'saturday_ends_at'   => '16:00',
                ]);
            }
        }
    }
}
