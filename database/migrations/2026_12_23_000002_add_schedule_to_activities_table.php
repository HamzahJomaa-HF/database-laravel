<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * schedule_type: dates     = start / end date only
 *                datetime  = same start_time / end_time on every day of the range
 *                multi_day = Day 1, Day 2... in schedule_days [{date, start_time, end_time}]
 * start_date / end_date are always filled (first / last day for multi_day).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->string('schedule_type', 20)->default('dates');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->json('schedule_days')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['schedule_type', 'start_time', 'end_time', 'schedule_days']);
        });
    }
};
