<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Bookings\ScheduleAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\RescheduleAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Jobs\SendCancellationNotification;
use App\Jobs\SendRescheduleNotification;
use App\Models\Appointment;
use App\Models\Employee;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MyAppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $appointments = Appointment::with(['employee', 'service'])
            ->where('user_id', $request->user()->id)
            ->orderByDesc('starts_at')
            ->paginate(15);

        return response()->json(AppointmentResource::collection($appointments)->response()->getData(true));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        $appointment = Appointment::with(['employee', 'service'])
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        return response()->json(new AppointmentResource($appointment));
    }

    public function cancel(Request $request, string $uuid): JsonResponse
    {
        $appointment = Appointment::where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($appointment->isCanceled()) {
            return response()->json(['message' => 'Appointment is already canceled.'], 422);
        }

        if ($appointment->starts_at->isPast()) {
            return response()->json(['message' => 'Cannot cancel a past appointment.'], 422);
        }

        $appointment->update([
            'status' => 'canceled',
            'canceled_at' => now(),
        ]);

        SendCancellationNotification::dispatch($appointment);

        return response()->json(new AppointmentResource($appointment->fresh(['employee', 'service'])));
    }

    public function reschedule(RescheduleAppointmentRequest $request, string $uuid): JsonResponse
    {
        $appointment = Appointment::with(['service'])
            ->where('uuid', $uuid)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        if ($appointment->isCanceled()) {
            return response()->json(['message' => 'Cannot reschedule a canceled appointment.'], 422);
        }

        if ($appointment->starts_at->isPast()) {
            return response()->json(['message' => 'Cannot reschedule a past appointment.'], 422);
        }

        $newStartsAt = Carbon::parse($request->input('starts_at'));

        if ($newStartsAt->eq($appointment->starts_at)) {
            return response()->json(['message' => 'The new time is the same as the current appointment time.'], 422);
        }

        $moved = DB::transaction(function () use ($appointment, $newStartsAt) {
            $employee = Employee::with(['schedules', 'scheduleExclusions'])
                ->lockForUpdate()
                ->findOrFail($appointment->employee_id);

            if (!ScheduleAvailability::slotAvailable($employee, $appointment->service, $newStartsAt, $appointment)) {
                return false;
            }

            $appointment->update([
                'starts_at' => $newStartsAt,
                'ends_at' => $newStartsAt->copy()->addMinutes($appointment->service->duration),
                'rescheduled_at' => now(),
            ]);

            return true;
        });

        if (!$moved) {
            return response()->json(['message' => 'The selected time slot is not available.'], 422);
        }

        SendRescheduleNotification::dispatch($appointment);

        return response()->json(new AppointmentResource($appointment->fresh(['employee', 'service'])));
    }
}
