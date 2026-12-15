<?php

namespace App\Providers;

use App\Domain\Booking\Availability\ScheduleSlotAvailability;
use App\Domain\Booking\Contracts\SlotAvailability;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SlotAvailability::class, ScheduleSlotAvailability::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The API has no web pages, so the reset link points at the
        // frontend's reset form instead of a named Laravel route.
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            return rtrim(config('app.frontend_url'), '/').'/reset-password?'.http_build_query([
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });
    }
}
