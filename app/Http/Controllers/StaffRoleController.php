<?php

namespace App\Http\Controllers;

use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffRoleController extends Controller
{
    public function index()
    {
        $roles = StaffRole::withCount('staff')->latest()->paginate(15);
        return view('staff_roles.index', compact('roles'));
    }

    public function create()
    {
        return view('staff_roles.create');
    }

    private function roleNameExists(string $name, ?int $ignoreId = null): bool
    {
        $normalized = mb_strtolower(trim($name));
        return StaffRole::withoutGlobalScopes()
            ->get()
            ->contains(function (StaffRole $role) use ($normalized, $ignoreId) {
                if ($ignoreId && $role->id === $ignoreId) {
                    return false;
                }
                return mb_strtolower(trim((string) $role->name)) === $normalized;
            });
    }

    private function validateRoleRequest(Request $request, ?int $ignoreRoleId = null, ?int $ignoreUserId = null, bool $allowCredentials = true): array
    {
        $employeeTypeKeys = array_keys(config('crm.employee_types', []));

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
                function ($attribute, $value, $fail) use ($ignoreRoleId) {
                    if ($this->roleNameExists((string) $value, $ignoreRoleId)) {
                        $fail('A role with this name already exists.');
                    }
                },
            ],
            'description' => 'nullable|string|max:1000',
            'employee_type' => ['nullable', 'string', Rule::in($employeeTypeKeys)],
            'permissions' => 'nullable|array',
        ];

        if ($allowCredentials) {
            $ignoreRoleClause = $ignoreRoleId ? ',' . $ignoreRoleId : '';
            $ignoreUserClause = $ignoreUserId ? ',' . $ignoreUserId : '';
            $rules['email'] = 'nullable|email|unique:staff_roles,email' . $ignoreRoleClause . '|unique:users,email' . $ignoreUserClause;
            $rules['password'] = 'nullable|string|min:8';
        }

        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        $validated = $this->validateRoleRequest($request);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        }

        $role = StaffRole::create($validated);

        if ($request->filled('email') && $request->filled('password')) {
            User::create([
                'name' => $role->name . ' Account',
                'email' => $role->email,
                'password' => $role->password, // Already hashed
                'role' => 'staff',
                'staff_role_id' => $role->id,
            ]);
        }

        return redirect()->route('staff-roles.index')->with('success', 'Role created successfully.');
    }

    public function storeInline(Request $request)
    {
        $validated = $this->validateRoleRequest($request, null, null, false);

        $role = StaffRole::create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'employee_type' => $validated['employee_type'] ?? null,
            'permissions' => $validated['permissions'] ?? [],
        ]);

        return response()->json([
            'message' => 'Role created successfully.',
            'role' => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'employee_type' => $role->employee_type,
                'employee_type_label' => $role->employee_type_label,
            ],
        ], 201);
    }

    public function edit($id)
    {
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        return view('staff_roles.edit', ['staffRole' => $staffRole]);
    }

    public function update(Request $request, $id)
    {
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        
        $userToIgnore = User::where('staff_role_id', $staffRole->id)->first();
        $validated = $this->validateRoleRequest($request, $staffRole->id, $userToIgnore?->id);

        $oldEmail = $staffRole->email;

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        $staffRole->update($validated);

        // Sync with User
        if ($staffRole->email) {
            $user = User::where('email', $oldEmail)->first();
            if ($user && $user->staff_role_id == $staffRole->id) {
                $user->update([
                    'name' => $staffRole->name . ' Account',
                    'email' => $staffRole->email,
                ]);
                if ($request->filled('password')) {
                    $user->update(['password' => $staffRole->password]);
                }
            } elseif (!$user) {
                // Create if not exists but we have email/pass now
                if ($request->filled('password')) {
                    User::create([
                        'name' => $staffRole->name . ' Account',
                        'email' => $staffRole->email,
                        'password' => $staffRole->password,
                        'role' => 'staff',
                        'staff_role_id' => $staffRole->id,
                    ]);
                }
            }
        }

        return redirect()->route('staff-roles.index')->with('success', 'Role information updated.');
    }

    public function permissions(Request $request)
    {
        $roles = StaffRole::all();
        $selectedRole = null;
        if ($request->filled('role_id')) {
            $selectedRole = StaffRole::find($request->role_id);
        }
        return view('staff_roles.permissions', compact('roles', 'selectedRole'));
    }

    public function savePermissions(Request $request, $id)
    {
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        
        // 1. Update Permissions & Branch Assignment
        $branchId = $request->role_branch_id === 'all' ? null : $request->role_branch_id;

        $staffRole->update([
            'permissions' => $request->input('permissions', []),
            'branch_id' => $branchId
        ]);

        // 2. Sync branch_id with ALL Users assigned to this role
        // This ensures staff members instantly move to the new branch assignment.
        User::where('staff_role_id', $staffRole->id)->update(['branch_id' => $branchId]);

        // 3. Update Role-Level Account (Master)
        if ($request->filled('role_email')) {
            $oldRoleEmail = $staffRole->email;
            $staffRole->email = $request->role_email;
            if ($request->filled('role_password')) {
                $staffRole->password = Hash::make($request->role_password);
            }
            $staffRole->save();

            // Sync with Role-Level User record
            $roleUser = User::where('staff_role_id', $staffRole->id)->where('email', $oldRoleEmail)->first();
            if ($roleUser) {
                $roleUser->email = $request->role_email;
                if ($request->filled('role_password')) {
                    $roleUser->password = $staffRole->password;
                }
                $roleUser->save();
            }
        }

        // Process Individual Staff User Logins
        $emails = $request->input('user_emails', []);
        $passwords = $request->input('user_passwords', []);

        foreach ($emails as $userId => $email) {
            $user = \App\Models\User::find($userId);
            if ($user && $user->staff_role_id == $staffRole->id) {
                $oldEmail = $user->email;
                $user->email = $email;

                if (!empty($passwords[$userId])) {
                    $user->password = \Illuminate\Support\Facades\Hash::make($passwords[$userId]);
                }

                $user->save();

                // Also update the Staff record if it exists and email matches
                \App\Models\Staff::where('email', $oldEmail)->update(['email' => $email]);
            }
        }

        return redirect()->back()->with('success', 'Business settings and user logins updated for ' . $staffRole->name);
    }

    public function destroy($id)
    {
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);

        if ($staffRole->staff()->count() > 0) {
            return redirect()->back()->with('error', 'Cannot delete role which is assigned to active employees. Reassign them first.');
        }

        // Dissociate or delete User logins assigned to this role
        $users = User::where('staff_role_id', $staffRole->id)->get();
        foreach ($users as $user) {
            try {
                $user->delete();
            } catch (\Exception $e) {
                // If user has historical records (like cash reconciliations), dissociate instead of hard deleting
                $user->update([
                    'staff_role_id' => null,
                    'role' => 'inactive'
                ]);
            }
        }

        $staffRole->delete();
        return redirect()->route('staff-roles.index')->with('success', 'Role and its associated login successfully deleted.');
    }
}
