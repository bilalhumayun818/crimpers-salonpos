<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (!Schema::hasColumn('staff', 'current_latitude')) {
                $table->decimal('current_latitude', 10, 7)->nullable()->after('user_id');
            }
            if (!Schema::hasColumn('staff', 'current_longitude')) {
                $table->decimal('current_longitude', 10, 7)->nullable()->after('current_latitude');
            }
            if (!Schema::hasColumn('staff', 'current_location_address')) {
                $table->string('current_location_address', 500)->nullable()->after('current_longitude');
            }
            if (!Schema::hasColumn('staff', 'current_location_missing')) {
                $table->boolean('current_location_missing')->default(false)->after('current_location_address');
            }
            if (!Schema::hasColumn('staff', 'current_location_updated_at')) {
                $table->timestamp('current_location_updated_at')->nullable()->after('current_location_missing');
            }
        });

        if (!Schema::hasTable('staff_location_logs')) {
            Schema::create('staff_location_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('branch_id')->nullable();
                $table->timestamp('logged_at');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('location_address', 500)->nullable();
                $table->boolean('location_missing')->default(false);
                $table->string('location_status', 50)->nullable();
                $table->string('login_source', 30)->nullable();
                $table->timestamps();

                $table->index(['staff_id', 'logged_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_location_logs');

        Schema::table('staff', function (Blueprint $table) {
            foreach ([
                'current_location_updated_at',
                'current_location_missing',
                'current_location_address',
                'current_longitude',
                'current_latitude',
            ] as $col) {
                if (Schema::hasColumn('staff', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

