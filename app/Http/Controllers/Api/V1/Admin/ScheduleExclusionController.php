<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CreateScheduleExclusionRequest;
use App\Http\Resources\ScheduleExclusionResource;
use App\Models\Employee;
use App\Models\ScheduleExclusion;
use Illuminate\Http\JsonResponse;

class ScheduleExclusionController extends Controller
{
    public function index(Employee $employee): JsonResponse
    {
        return response()->json(ScheduleExclusionResource::collection($employee->scheduleExclusions));
    }

    public function store(CreateScheduleExclusionRequest $request, Employee $employee): JsonResponse
    {
        $exclusion = $employee->scheduleExclusions()->create($request->validated());

        return response()->json(new ScheduleExclusionResource($exclusion), 201);
    }

    public function destroy(Employee $employee, ScheduleExclusion $exclusion): JsonResponse
    {
        abort_if($exclusion->employee_id !== $employee->id, 404);

        $exclusion->delete();

        return response()->json(null, 204);
    }
}
