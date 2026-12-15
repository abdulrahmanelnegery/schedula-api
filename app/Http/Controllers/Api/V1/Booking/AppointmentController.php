<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Domain\Booking\Actions\BookAppointment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Booking\CreateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use Illuminate\Http\JsonResponse;

class AppointmentController extends Controller
{
    public function store(CreateAppointmentRequest $request, BookAppointment $bookAppointment): JsonResponse
    {
        $appointment = $bookAppointment->handle($request->toBookingData());

        return response()->json(new AppointmentResource($appointment), 201);
    }
}
