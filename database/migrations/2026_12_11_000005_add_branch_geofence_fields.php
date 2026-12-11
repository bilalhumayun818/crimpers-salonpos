<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('allowed_radius_m')->default(100);
        });

        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->string('branch_match_status', 24)->nullable();
            $table->decimal('branch_distance_m', 10, 1)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $table->dropColumn(['branch_match_status', 'branch_distance_m']);
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude', 'allowed_radius_m']);
        });
    }
};
