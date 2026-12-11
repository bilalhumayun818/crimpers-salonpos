<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_attendances', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('staff_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('staff_attendances', 'latitude')) {
                $table->decimal('latitude', 10, 7)->nullable()->after('notes');
            }
            if (!Schema::hasColumn('staff_attendances', 'longitude')) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            }
            if (!Schema::hasColumn('staff_attendances', 'location_address')) {
                $table->string('location_address', 500)->nullable()->after('longitude');
            }
            if (!Schema::hasColumn('staff_attendances', 'location_missing')) {
                $table->boolean('location_missing')->default(false)->after('location_address');
            }
            if (!Schema::hasColumn('staff_attendances', 'location_status')) {
                $table->string('location_status', 50)->nullable()->after('location_missing');
            }
            if (!Schema::hasColumn('staff_attendances', 'login_source')) {
                $table->string('login_source', 30)->nullable()->after('location_status');
            }
            if (!Schema::hasColumn('staff_attendances', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('login_source');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendances', function (Blueprint $table) {
            $cols = ['user_id', 'latitude', 'longitude', 'location_address', 'location_missing', 'location_status', 'login_source', 'synced_at'];
            if (Schema::hasColumn('staff_attendances', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            foreach (array_diff($cols, ['user_id']) as $col) {
                if (Schema::hasColumn('staff_attendances', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

