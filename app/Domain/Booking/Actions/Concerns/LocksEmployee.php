<?php

namespace App\Domain\Booking\Actions\Concerns;

use App\Models\Employee;

trait LocksEmployee
{
    /**
     * Lock the employee row for the rest of the transaction, so two requests
     * for the same slot are checked one after the other instead of both
     * seeing it free.
     */
    protected function lockEmployee(int $employeeId): Employee
    {
        return Employee::with(['schedules', 'scheduleExclusions'])
            ->lockForUpdate()
            ->findOrFail($employeeId);
    }
}
