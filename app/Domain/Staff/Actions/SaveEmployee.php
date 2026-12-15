<?php

namespace App\Domain\Staff\Actions;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates or updates an employee and the services they offer.
 */
class SaveEmployee
{
    /**
     * @param  array{name?: string, profile_photo_url?: ?string}  $attributes
     * @param  list<int>|null  $serviceIds  null leaves the current services as they are
     */
    public function handle(Employee $employee, array $attributes, ?array $serviceIds = null): Employee
    {
        if (isset($attributes['name'])) {
            $attributes['slug'] = Str::slug($attributes['name']);
        }

        DB::transaction(function () use ($employee, $attributes, $serviceIds) {
            $employee->fill($attributes)->save();

            if ($serviceIds !== null) {
                $employee->services()->sync($serviceIds);
            }
        });

        return $employee->load('services');
    }
}
