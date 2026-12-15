<?php

use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Booking\AppointmentController;
use App\Http\Controllers\Api\V1\Booking\AppointmentLookupController;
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
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword']);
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
    Route::get('appointments/{uuid}', [AppointmentLookupController::class, 'show']);

    // Customer (authenticated)
    Route::middleware('auth:sanctum')->prefix('my')->group(function () {
        Route::get('appointments', [MyAppointmentController::class, 'index']);
        Route::get('appointments/{uuid}', [MyAppointmentController::class, 'show']);
        Route::post('appointments/{uuid}/cancel', [MyAppointmentController::class, 'cancel']);
        Route::post('appointments/{uuid}/reschedule', [MyAppointmentController::class, 'reschedule']);
    });

    // Admin
    Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
        Route::get('stats', [Admin\StatsController::class, 'index']);
        Route::apiResource('employees', Admin\EmployeeController::class);
        Route::apiResource('services', Admin\ServiceController::class);
        Route::get('appointments', [Admin\AppointmentController::class, 'index']);
        Route::get('appointments/{appointment:uuid}', [Admin\AppointmentController::class, 'show']);
        Route::patch('appointments/{appointment:uuid}/status', [Admin\AppointmentController::class, 'updateStatus']);

        // Employee schedules and exclusions
        Route::get('employees/{employee}/schedules', [Admin\ScheduleController::class, 'index']);
        Route::post('employees/{employee}/schedules', [Admin\ScheduleController::class, 'store']);
        Route::put('employees/{employee}/schedules/{schedule}', [Admin\ScheduleController::class, 'update']);
        Route::delete('employees/{employee}/schedules/{schedule}', [Admin\ScheduleController::class, 'destroy']);

        Route::get('employees/{employee}/exclusions', [Admin\ScheduleExclusionController::class, 'index']);
        Route::post('employees/{employee}/exclusions', [Admin\ScheduleExclusionController::class, 'store']);
        Route::delete('employees/{employee}/exclusions/{exclusion}', [Admin\ScheduleExclusionController::class, 'destroy']);
    });
});
