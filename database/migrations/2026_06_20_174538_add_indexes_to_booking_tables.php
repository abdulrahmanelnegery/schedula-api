<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->index('email');
            $table->index('status');
            $table->index('starts_at');
            $table->index('uuid');
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->index(['employee_id', 'starts_at', 'ends_at']);
        });

        Schema::table('schedule_exclusions', function (Blueprint $table) {
            $table->index(['employee_id', 'starts_at', 'ends_at']);
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropIndex(['email']);
            $table->dropIndex(['status']);
            $table->dropIndex(['starts_at']);
            $table->dropIndex(['uuid']);
        });

        Schema::table('schedules', function (Blueprint $table) {
            $table->dropIndex(['employee_id', 'starts_at', 'ends_at']);
        });

        Schema::table('schedule_exclusions', function (Blueprint $table) {
            $table->dropIndex(['employee_id', 'starts_at', 'ends_at']);
        });
    }
};
