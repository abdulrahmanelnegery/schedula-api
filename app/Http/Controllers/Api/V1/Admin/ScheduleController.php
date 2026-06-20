<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertScheduleRequest;
use App\Http\Resources\ScheduleResource;
use App\Models\Employee;
use App\Models\Schedule;
use Illuminate\Http\JsonResponse;

class ScheduleController extends Controller
{
    public function index(Employee $employee): JsonResponse
    {
        return response()->json(ScheduleResource::collection($employee->schedules));
    }

    public function store(UpsertScheduleRequest $request, Employee $employee): JsonResponse
    {
        $schedule = $employee->schedules()->create($request->validated());

        return response()->json(new ScheduleResource($schedule), 201);
    }

    public function update(UpsertScheduleRequest $request, Employee $employee, Schedule $schedule): JsonResponse
    {
        abort_if($schedule->employee_id !== $employee->id, 404);

        $schedule->update($request->validated());

        return response()->json(new ScheduleResource($schedule->fresh()));
    }

    public function destroy(Employee $employee, Schedule $schedule): JsonResponse
    {
        abort_if($schedule->employee_id !== $employee->id, 404);

        $schedule->delete();

        return response()->json(null, 204);
    }
}
