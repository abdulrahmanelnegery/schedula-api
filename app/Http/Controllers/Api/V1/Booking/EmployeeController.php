<?php

namespace App\Http\Controllers\Api\V1\Booking;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Employee::with('services');

        if ($request->has('service_id')) {
            $query->whereHas('services', fn ($q) => $q->where('services.id', $request->integer('service_id')));
        }

        return response()->json(EmployeeResource::collection($query->get()));
    }

    public function show(Employee $employee): JsonResponse
    {
        $employee->load('services');

        return response()->json(new EmployeeResource($employee));
    }
}
