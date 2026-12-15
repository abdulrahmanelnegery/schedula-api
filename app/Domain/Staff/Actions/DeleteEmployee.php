<?php

namespace App\Domain\Staff\Actions;

use App\Domain\Shared\Exceptions\ResourceInUse;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class DeleteEmployee
{
    /**
     * Appointments are the business history, so an employee who has any is kept.
     *
     * @throws ResourceInUse
     */
    public function handle(Employee $employee): void
    {
        if ($employee->appointments()->exists()) {
            throw new ResourceInUse('This employee has appointments, so they cannot be deleted. Remove their schedules instead to stop new bookings.');
        }

        DB::transaction(function () use ($employee) {
            $employee->schedules()->delete();
            $employee->scheduleExclusions()->delete();
            $employee->services()->detach();
            $employee->delete();
        });
    }
}
