<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Booking\AppointmentController;
use App\Http\Controllers\Api\V1\Booking\AvailabilityController;
use App\Http\Controllers\Api\V1\Booking\EmployeeController;
use App\Http\Controllers\Api\V1\Booking\ServiceController;
use App\Http\Controllers\Api\V1\Customer\MyAppointmentController;
use App\Http\Controllers\Api\V1\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Auth
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);
    });

    // Public booking
    Route::get('services', [ServiceController::class, 'index']);
    Route::get('services/{service}', [ServiceController::class, 'show']);
    Route::get('employees', [EmployeeController::class, 'index']);
    Route::get('employees/{employee}', [EmployeeController::class, 'show']);
    Route::get('employees/{employee}/availability', [AvailabilityController::class, 'show']);
    Route::post('appointments', [AppointmentController::class, 'store']);

    // Customer (authenticated)
    Route::middleware('auth:sanctum')->prefix('my')->group(function () {
        Route::get('appointments', [MyAppointmentController::class, 'index']);
        Route::get('appointments/{uuid}', [MyAppointmentController::class, 'show']);
        Route::post('appointments/{uuid}/cancel', [MyAppointmentController::class, 'cancel']);
    });

    // Admin
    Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
        Route::apiResource('employees', Admin\EmployeeController::class);
        Route::apiResource('services', Admin\ServiceController::class);
        Route::get('appointments', [Admin\AppointmentController::class, 'index']);
        Route::get('appointments/{appointment}', [Admin\AppointmentController::class, 'show']);
        Route::patch('appointments/{appointment}/status', [Admin\AppointmentController::class, 'updateStatus']);
    });
});
