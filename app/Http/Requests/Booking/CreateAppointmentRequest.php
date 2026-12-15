<?php

namespace App\Http\Requests\Booking;

use App\Domain\Booking\Data\BookingData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

class CreateAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    public function toBookingData(): BookingData
    {
        return new BookingData(
            employeeId: $this->integer('employee_id'),
            serviceId: $this->integer('service_id'),
            startsAt: CarbonImmutable::parse($this->input('starts_at')),
            name: $this->input('name'),
            email: $this->input('email'),
            userId: $this->user('sanctum')?->id,
        );
    }
}
