<?php

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Actions\Concerns\LocksEmployee;
use App\Domain\Booking\Contracts\SlotAvailability;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Enums\AppointmentStatus;
use App\Domain\Booking\Events\AppointmentBooked;
use App\Domain\Booking\Exceptions\SlotUnavailable;
use App\Models\Appointment;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

class BookAppointment
{
    use LocksEmployee;

    public function __construct(private readonly SlotAvailability $availability)
    {
    }

    /**
     * @throws SlotUnavailable when the employee does not offer the service or the time is taken.
     */
    public function handle(BookingData $data): Appointment
    {
        $service = Service::findOrFail($data->serviceId);

        $appointment = DB::transaction(function () use ($data, $service) {
            $employee = $this->lockEmployee($data->employeeId);

            if (! $employee->services()->whereKey($service->id)->exists()
                || ! $this->availability->isAvailable($employee, $service, $data->startsAt)) {
                throw new SlotUnavailable();
            }

            return Appointment::create([
                'employee_id' => $employee->id,
                'service_id' => $service->id,
                'user_id' => $data->userId,
                'starts_at' => $data->startsAt,
                'ends_at' => $data->startsAt->addMinutes($service->duration),
                'name' => $data->name,
                'email' => $data->email,
                'status' => AppointmentStatus::Pending,
            ]);
        });

        AppointmentBooked::dispatch($appointment);

        return $appointment->load(['employee', 'service']);
    }
}
