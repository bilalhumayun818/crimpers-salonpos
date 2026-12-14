<?php

use App\Models\Staff;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('staff', 'staff_role_id')) {
            return;
        }

        DB::transaction(function () {
            $duplicateRoleIds = DB::table('staff')
                ->select('staff_role_id')
                ->whereNotNull('staff_role_id')
                ->groupBy('staff_role_id')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('staff_role_id');

            foreach ($duplicateRoleIds as $roleId) {
                $role = StaffRole::withoutGlobalScopes()->find($roleId);
                if (!$role) {
                    continue;
                }

                $assignedStaff = Staff::withoutGlobalScopes()
                    ->where('staff_role_id', $roleId)
                    ->orderBy('id')
                    ->get();

                foreach ($assignedStaff->skip(1) as $staff) {
                    $roleName = trim((string) $role->name);
                    $staffName = trim((string) $staff->name);
                    $personalRole = StaffRole::create([
                        'name' => Str::limit($roleName, 140, '') . ' - ' . Str::limit($staffName, 70, '') . ' (' . $staff->id . ')',
                        'description' => $role->description,
                        'employee_type' => $role->employee_type,
                        'permissions' => $role->permissions,
                        'email' => null,
                        'password' => null,
                        'branch_id' => $staff->branch_id ?? $role->branch_id,
                    ]);

                    $staff->update(['staff_role_id' => $personalRole->id]);

                    $user = $staff->user_id
                        ? User::find($staff->user_id)
                        : User::where('email', $staff->email)
                            ->where('staff_role_id', $roleId)
                            ->first();

                    if ($user) {
                        $user->update(['staff_role_id' => $personalRole->id]);
                    }
                }
            }
        });

        if (!Schema::hasIndex('staff', 'staff_staff_role_id_unique', 'unique')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->unique('staff_role_id', 'staff_staff_role_id_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('staff', 'staff_staff_role_id_unique', 'unique')) {
            Schema::table('staff', function (Blueprint $table) {
                $table->dropUnique('staff_staff_role_id_unique');
            });
        }
    }
};
