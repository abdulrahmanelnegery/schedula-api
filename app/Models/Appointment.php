<?php

namespace App\Models;

use App\Domain\Booking\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasFactory;

    protected $casts = [
        'status' => AppointmentStatus::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'canceled_at' => 'datetime',
        'rescheduled_at' => 'datetime',
    ];

    protected $fillable = [
        'employee_id', 'service_id', 'user_id',
        'starts_at', 'ends_at',
        'name', 'email', 'status', 'canceled_at', 'rescheduled_at',
    ];

    public static function booted()
    {
        static::creating(function (Appointment $appointment) {
            $appointment->uuid = str()->uuid();
        });
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function isCanceled(): bool
    {
        return $this->canceled_at !== null;
    }

    public function isRescheduled(): bool
    {
        return $this->rescheduled_at !== null;
    }
}
