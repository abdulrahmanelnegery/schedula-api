<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Bookings\ScheduleAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CreateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Jobs\SendBookingConfirmation;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;

class AppointmentController extends Controller
{
    public function store(CreateAppointmentRequest $request): JsonResponse
    {
        $employee = Employee::with(['schedules', 'scheduleExclusions'])->findOrFail($request->integer('employee_id'));
        $service = Service::findOrFail($request->integer('service_id'));
        $startsAt = Carbon::parse($request->input('starts_at'));

        if (!$this->slotIsAvailable($employee, $service, $startsAt)) {
            return response()->json(['message' => 'The selected time slot is not available.'], 422);
        }

        $appointment = Appointment::create([
            'employee_id' => $employee->id,
            'service_id' => $service->id,
            'user_id' => $request->user()?->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($service->duration),
            'name' => $request->input('name'),
            'email' => $request->input('email'),
            'status' => 'pending',
        ]);

        $appointment->load(['employee', 'service']);

        SendBookingConfirmation::dispatch($appointment);

        return response()->json(new AppointmentResource($appointment), 201);
    }

    private function slotIsAvailable(Employee $employee, Service $service, Carbon $startsAt): bool
    {
        $periods = (new ScheduleAvailability($employee, $service))
            ->forPeriod($startsAt->copy()->startOfDay(), $startsAt->copy()->endOfDay());

        foreach ($periods as $period) {
            if ($period->contains($startsAt)) {
                return true;
            }
        }

        return false;
    }
}
