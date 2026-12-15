<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Domain\Booking\Actions\CancelAppointment;
use App\Domain\Booking\Actions\RescheduleAppointment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\RescheduleAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyAppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $appointments = $request->user()->appointments()
            ->with(['employee', 'service'])
            ->orderByDesc('starts_at')
            ->paginate(15);

        return response()->json(AppointmentResource::collection($appointments)->response()->getData(true));
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        return response()->json(new AppointmentResource(
            $this->findOwn($request, $uuid)->load(['employee', 'service'])
        ));
    }

    public function cancel(Request $request, string $uuid, CancelAppointment $cancelAppointment): JsonResponse
    {
        $appointment = $cancelAppointment->handle($this->findOwn($request, $uuid));

        return response()->json(new AppointmentResource($appointment));
    }

    public function reschedule(RescheduleAppointmentRequest $request, string $uuid, RescheduleAppointment $rescheduleAppointment): JsonResponse
    {
        $appointment = $rescheduleAppointment->handle($this->findOwn($request, $uuid), $request->newStartsAt());

        return response()->json(new AppointmentResource($appointment));
    }

    /**
     * A customer only ever sees their own appointments; anyone else's is a 404.
     */
    private function findOwn(Request $request, string $uuid): Appointment
    {
        return $request->user()->appointments()->where('uuid', $uuid)->firstOrFail();
    }
}
