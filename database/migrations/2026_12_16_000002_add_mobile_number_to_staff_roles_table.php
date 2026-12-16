<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('staff_roles', 'mobile_number')) {
            Schema::table('staff_roles', function (Blueprint $table) {
                $table->string('mobile_number', 11)->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('staff_roles', 'mobile_number')) {
            Schema::table('staff_roles', function (Blueprint $table) {
                $table->dropUnique(['mobile_number']);
                $table->dropColumn('mobile_number');
            });
        }
    }
};
