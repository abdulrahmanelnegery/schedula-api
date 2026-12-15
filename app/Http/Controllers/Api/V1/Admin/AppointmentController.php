<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Jobs\SendCancellationNotification;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Appointment::with(['employee', 'service', 'user']);

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }

        if ($request->filled('date')) {
            $query->whereDate('starts_at', $request->input('date'));
        }

        $appointments = $query->orderByDesc('starts_at')->paginate(20);

        return response()->json(AppointmentResource::collection($appointments)->response()->getData(true));
    }

    public function show(Appointment $appointment): JsonResponse
    {
        $appointment->load(['employee', 'service', 'user']);

        return response()->json(new AppointmentResource($appointment));
    }

    public function updateStatus(Request $request, Appointment $appointment): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:pending,confirmed,canceled,completed,no_show'],
        ]);

        $data = ['status' => $request->input('status')];
        $isNewCancellation = $request->input('status') === 'canceled' && !$appointment->isCanceled();

        if ($isNewCancellation) {
            $data['canceled_at'] = now();
        }

        $appointment->update($data);

        if ($isNewCancellation) {
            SendCancellationNotification::dispatch($appointment);
        }

        return response()->json(new AppointmentResource($appointment->fresh(['employee', 'service'])));
    }
}
