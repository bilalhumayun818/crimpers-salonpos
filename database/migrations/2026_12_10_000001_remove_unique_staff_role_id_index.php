<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('staff', 'staff_staff_role_id_unique', 'unique')) {
            if (!Schema::hasIndex('staff', 'staff_staff_role_id_index')) {
                Schema::table('staff', function (Blueprint $table) {
                    $table->index('staff_role_id', 'staff_staff_role_id_index');
                });
            }

            Schema::table('staff', function (Blueprint $table) {
                $table->dropUnique('staff_staff_role_id_unique');
            });
        }
    }

    public function down(): void
    {
        // Restoring this index would prevent multiple staff members sharing a role.
    }
};
