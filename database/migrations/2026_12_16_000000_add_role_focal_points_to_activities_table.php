<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Focal point classification on activities:
 *  - Data Focal Points           -> existing activity_focal_points (employees, drive access + participant tracking)
 *  - Implementation Focal Point  -> implementation_focal_point_id (employee, name only)
 *  - Reporting Focal Point       -> reporting_focal_point_id (employee, name only)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'implementation_focal_point_id')) {
                $table->uuid('implementation_focal_point_id')->nullable(); // employees.employee_id
            }
            if (!Schema::hasColumn('activities', 'reporting_focal_point_id')) {
                $table->uuid('reporting_focal_point_id')->nullable();      // employees.employee_id
            }
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['implementation_focal_point_id', 'reporting_focal_point_id']);
        });
    }
};
