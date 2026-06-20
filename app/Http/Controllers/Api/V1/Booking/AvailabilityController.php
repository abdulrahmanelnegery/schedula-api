<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Bookings\ScheduleAvailability;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Period\Period;

class AvailabilityController extends Controller
{
    public function show(Request $request, Employee $employee): JsonResponse
    {
        $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['sometimes', 'date', 'after_or_equal:today'],
        ]);

        $service = Service::findOrFail($request->integer('service_id'));

        $employee->load(['schedules', 'scheduleExclusions']);

        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))
            : now();

        $periods = (new ScheduleAvailability($employee, $service))
            ->forPeriod($date->copy()->startOfDay(), $date->copy()->endOfDay());

        $slots = collect();
        foreach ($periods as $period) {
            $current = Carbon::instance($period->includedStart());
            $end = Carbon::instance($period->includedEnd());

            while ($current->lessThanOrEqualTo($end)) {
                $slots->push($current->copy()->toIso8601String());
                $current->addMinutes($service->duration);
            }
        }

        return response()->json([
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'date' => $date->toDateString(),
            'duration_minutes' => $service->duration,
            'slots' => $slots->values(),
        ]);
    }
}
