<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Jobs\SendCancellationNotification;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
