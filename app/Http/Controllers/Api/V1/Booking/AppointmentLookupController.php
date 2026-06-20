<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Http\Controllers\Controller;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentLookupController extends Controller
{
    public function show(Request $request, string $uuid): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $appointment = Appointment::where('uuid', $uuid)
            ->where('email', $request->query('email'))
            ->with(['employee', 'service'])
            ->firstOrFail();

        return response()->json(new AppointmentResource($appointment));
    }
}
