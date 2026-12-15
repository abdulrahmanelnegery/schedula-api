<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Booking\Actions\ChangeAppointmentStatus;
use App\Domain\Booking\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $appointments = Appointment::with(['employee', 'service', 'user'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('employee_id'), fn ($query) => $query->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('date'), fn ($query) => $query->whereDate('starts_at', $request->input('date')))
            ->orderByDesc('starts_at')
            ->paginate(20);

        return response()->json(AppointmentResource::collection($appointments)->response()->getData(true));
    }

    public function show(Appointment $appointment): JsonResponse
    {
        return response()->json(new AppointmentResource($appointment->load(['employee', 'service', 'user'])));
    }

    public function updateStatus(Request $request, Appointment $appointment, ChangeAppointmentStatus $changeStatus): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', Rule::enum(AppointmentStatus::class)],
        ]);

        $appointment = $changeStatus->handle($appointment, AppointmentStatus::from($request->input('status')));

        return response()->json(new AppointmentResource($appointment));
    }
}
