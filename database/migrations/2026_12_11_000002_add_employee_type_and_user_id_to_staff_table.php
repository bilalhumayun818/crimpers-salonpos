<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (!Schema::hasColumn('staff', 'employee_type')) {
                $table->string('employee_type')->nullable()->after('position');
            }
            if (!Schema::hasColumn('staff', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('staff_role_id')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff', function (Blueprint $table) {
            if (Schema::hasColumn('staff', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            if (Schema::hasColumn('staff', 'employee_type')) {
                $table->dropColumn('employee_type');
            }
        });
    }
};

