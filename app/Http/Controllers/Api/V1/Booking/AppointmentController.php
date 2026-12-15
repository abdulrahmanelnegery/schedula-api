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
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function store(CreateAppointmentRequest $request): JsonResponse
    {
        $service = Service::findOrFail($request->integer('service_id'));
        $startsAt = Carbon::parse($request->input('starts_at'));

        // Lock the employee row so two requests for the same slot are checked
        // one after the other instead of both seeing it free.
        $appointment = DB::transaction(function () use ($request, $service, $startsAt) {
            $employee = Employee::with(['schedules', 'scheduleExclusions'])
                ->lockForUpdate()
                ->findOrFail($request->integer('employee_id'));

            if (!$employee->services()->whereKey($service->id)->exists()
                || !ScheduleAvailability::slotAvailable($employee, $service, $startsAt)) {
                return null;
            }

            return Appointment::create([
                'employee_id' => $employee->id,
                'service_id' => $service->id,
                'user_id' => $request->user()?->id,
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->copy()->addMinutes($service->duration),
                'name' => $request->input('name'),
                'email' => $request->input('email'),
                'status' => 'pending',
            ]);
        });

        if ($appointment === null) {
            return response()->json(['message' => 'The selected time slot is not available.'], 422);
        }

        $appointment->load(['employee', 'service']);

        SendBookingConfirmation::dispatch($appointment);

        return response()->json(new AppointmentResource($appointment), 201);
    }
}
