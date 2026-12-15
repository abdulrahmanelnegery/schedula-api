<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Domain\Booking\Contracts\SlotAvailability;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailabilityController extends Controller
{
    public function show(Request $request, Employee $employee, SlotAvailability $availability): JsonResponse
    {
        $request->validate([
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'date' => ['sometimes', 'date', 'after_or_equal:today'],
        ]);

        $service = Service::findOrFail($request->integer('service_id'));
        $date = $request->filled('date') ? Carbon::parse($request->input('date')) : now();

        $employee->load(['schedules', 'scheduleExclusions']);

        return response()->json([
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'date' => $date->toDateString(),
            'duration_minutes' => $service->duration,
            'slots' => $availability->startTimesOn($employee, $service, $date)->values(),
        ]);
    }
}
