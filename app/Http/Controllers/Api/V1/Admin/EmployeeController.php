<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Domain\Staff\Actions\DeleteEmployee;
use App\Domain\Staff\Actions\SaveEmployee;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpsertEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;

class EmployeeController extends Controller
{
    public function __construct(private readonly SaveEmployee $saveEmployee)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(EmployeeResource::collection(Employee::with('services')->get()));
    }

    public function store(UpsertEmployeeRequest $request): JsonResponse
    {
        $employee = $this->saveEmployee->handle(new Employee(), $request->employeeAttributes(), $request->serviceIds());

        return response()->json(new EmployeeResource($employee), 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json(new EmployeeResource($employee->load('services')));
    }

    public function update(UpsertEmployeeRequest $request, Employee $employee): JsonResponse
    {
        $employee = $this->saveEmployee->handle($employee, $request->employeeAttributes(), $request->serviceIds());

        return response()->json(new EmployeeResource($employee));
    }

    public function destroy(Employee $employee, DeleteEmployee $deleteEmployee): JsonResponse
    {
        $deleteEmployee->handle($employee);

        return response()->json(null, 204);
    }
}
