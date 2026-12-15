<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

test('forgot password sends a reset link that points at the frontend', function () {
    Notification::fake();
    config(['app.frontend_url' => 'https://app.example.test']);
    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/v1/auth/forgot-password', ['email' => 'jane@example.com'])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, 'https://app.example.test/reset-password?token=')
            && str_contains($url, 'email=jane%40example.com');
    });
});

test('forgot password gives the same answer for an unknown email', function () {
    Notification::fake();
    User::factory()->create(['email' => 'jane@example.com']);

    $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'jane@example.com'])->assertOk()->json();
    $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->json();
    // A second request inside the one-minute throttle looks the same too.
    $throttled = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'jane@example.com'])->assertOk()->json();

    expect($unknown)->toBe($known)->and($throttled)->toBe($known);
});

test('reset password changes the password and signs out other devices', function () {
    $user = User::factory()->create(['email' => 'jane@example.com']);
    $user->createToken('old-device');
    $token = Password::createToken($user);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => $token,
        'email' => 'jane@example.com',
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertOk();

    expect(Hash::check('a-new-password', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

test('reset password rejects a wrong token', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    $this->postJson('/api/v1/auth/reset-password', [
        'token' => 'not-a-real-token',
        'email' => 'jane@example.com',
        'password' => 'a-new-password',
        'password_confirmation' => 'a-new-password',
    ])->assertStatus(422);
});
