<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(EmployeeResource::collection(Employee::with('services')->get()));
    }

    public function store(UpsertEmployeeRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['slug'] = Str::slug($data['name']);

        $employee = Employee::create($data);

        if ($request->has('service_ids')) {
            $employee->services()->sync($request->input('service_ids'));
        }

        return response()->json(new EmployeeResource($employee->load('services')), 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json(new EmployeeResource($employee->load('services')));
    }

    public function update(UpsertEmployeeRequest $request, Employee $employee): JsonResponse
    {
        $data = $request->validated();
        if (isset($data['name'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $employee->update($data);

        if ($request->has('service_ids')) {
            $employee->services()->sync($request->input('service_ids'));
        }

        return response()->json(new EmployeeResource($employee->fresh('services')));
    }

    public function destroy(Employee $employee): JsonResponse
    {
        // Appointments are the business history, so an employee who has any is kept.
        if ($employee->appointments()->exists()) {
            return response()->json([
                'message' => 'This employee has appointments, so they cannot be deleted. Remove their schedules instead to stop new bookings.',
            ], 409);
        }

        DB::transaction(function () use ($employee) {
            $employee->schedules()->delete();
            $employee->scheduleExclusions()->delete();
            $employee->services()->detach();
            $employee->delete();
        });

        return response()->json(null, 204);
    }
}
