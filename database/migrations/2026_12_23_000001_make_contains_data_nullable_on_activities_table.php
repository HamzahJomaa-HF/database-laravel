<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * contains_data: null = not set, true = yes, false = no data (stops the daily data reminder).
 * Until now false was only the default, so it becomes "not set".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            $table->boolean('contains_data')->nullable()->default(null)->change();
        });

        DB::table('activities')->where('contains_data', false)->update(['contains_data' => null]);
    }

    public function down(): void
    {
        DB::table('activities')->whereNull('contains_data')->update(['contains_data' => false]);

        Schema::table('activities', function (Blueprint $table) {
            $table->boolean('contains_data')->nullable(false)->default(false)->change();
        });
    }
};
