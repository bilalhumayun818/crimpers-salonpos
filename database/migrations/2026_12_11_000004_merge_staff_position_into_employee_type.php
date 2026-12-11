<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('staff', 'employee_type')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->string('employee_type')->nullable()->after('position');
            });
        }

        if (Schema::hasColumn('staff', 'position')) {
            DB::table('staff')
                ->where(function ($query) {
                    $query->whereNull('employee_type')
                        ->orWhere('employee_type', '');
                })
                ->whereNotNull('position')
                ->update([
                    'employee_type' => DB::raw('position'),
                ]);

            Schema::table('staff', function (Blueprint $table) {
                $table->dropColumn('position');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('staff', 'position')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->string('position')->default('Employee')->after('cnic');
            });
        }

        if (Schema::hasColumn('staff', 'employee_type')) {
            DB::table('staff')
                ->whereNotNull('employee_type')
                ->update([
                    'position' => DB::raw('employee_type'),
                ]);
        }
    }
};

