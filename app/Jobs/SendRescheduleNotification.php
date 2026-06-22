<?php

namespace App\Jobs;

use App\Mail\BookingRescheduled;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendRescheduleNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public Appointment $appointment) {}

    public function handle(): void
    {
        $this->appointment->loadMissing(['employee', 'service']);

        Mail::to($this->appointment->email)->send(new BookingRescheduled($this->appointment));
    }
}
