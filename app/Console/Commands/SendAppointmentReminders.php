<?php

namespace App\Console\Commands;

use App\Domain\Booking\Enums\AppointmentStatus;
use App\Jobs\SendReminderNotification;
use App\Models\Appointment;
use Illuminate\Console\Command;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Send reminder emails for appointments starting within the next 24 hours';

    public function handle(): void
    {
        $windowStart = now()->addHours(23);
        $windowEnd = now()->addHours(25);

        $appointments = Appointment::with(['employee', 'service'])
            ->whereIn('status', AppointmentStatus::upcoming())
            ->whereBetween('starts_at', [$windowStart, $windowEnd])
            ->get();

        foreach ($appointments as $appointment) {
            SendReminderNotification::dispatch($appointment);
        }

        $this->info("Queued reminders for {$appointments->count()} appointment(s).");
    }
}
