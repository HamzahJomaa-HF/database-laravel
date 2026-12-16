<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Implementation & Reporting focal points become MULTIPLE employees per activity.
 *
 * Moves the single-value columns activities.implementation_focal_point_id /
 * reporting_focal_point_id into a pivot table (one row per activity, employee, role),
 * then drops those columns. (Data focal points stay in activity_focal_points.)
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('activity_role_focal_points')) {
            Schema::create('activity_role_focal_points', function (Blueprint $table) {
                $table->uuid('activity_id');                // activities.activity_id
                $table->uuid('employee_id');                // employees.employee_id
                $table->string('role', 20);                 // implementation | reporting
                $table->timestamps();

                $table->primary(['activity_id', 'employee_id', 'role']);
                $table->index('employee_id');
            });
        }

        // Carry over the values saved while these were single selects
        foreach (['implementation' => 'implementation_focal_point_id', 'reporting' => 'reporting_focal_point_id'] as $role => $column) {
            if (!Schema::hasColumn('activities', $column)) {
                continue;
            }
            DB::statement("
                INSERT INTO activity_role_focal_points (activity_id, employee_id, role, created_at, updated_at)
                SELECT activity_id, {$column}, ?, NOW(), NOW()
                FROM activities
                WHERE {$column} IS NOT NULL
                ON CONFLICT DO NOTHING
            ", [$role]);
        }

        Schema::table('activities', function (Blueprint $table) {
            foreach (['implementation_focal_point_id', 'reporting_focal_point_id'] as $column) {
                if (Schema::hasColumn('activities', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            if (!Schema::hasColumn('activities', 'implementation_focal_point_id')) {
                $table->uuid('implementation_focal_point_id')->nullable();
            }
            if (!Schema::hasColumn('activities', 'reporting_focal_point_id')) {
                $table->uuid('reporting_focal_point_id')->nullable();
            }
        });

        // Keep one person per role (the earliest added) when going back to single values
        foreach (['implementation' => 'implementation_focal_point_id', 'reporting' => 'reporting_focal_point_id'] as $role => $column) {
            DB::statement("
                UPDATE activities a SET {$column} = r.employee_id
                FROM (
                    SELECT DISTINCT ON (activity_id) activity_id, employee_id
                    FROM activity_role_focal_points WHERE role = ?
                    ORDER BY activity_id, created_at
                ) r
                WHERE r.activity_id = a.activity_id
            ", [$role]);
        }

        Schema::dropIfExists('activity_role_focal_points');
    }
};
