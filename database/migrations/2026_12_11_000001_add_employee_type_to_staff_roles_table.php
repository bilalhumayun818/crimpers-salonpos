<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_roles', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_roles', 'employee_type')) {
                $table->string('employee_type')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('staff_roles', function (Blueprint $table) {
            if (Schema::hasColumn('staff_roles', 'employee_type')) {
                $table->dropColumn('employee_type');
            }
        });
    }
};

