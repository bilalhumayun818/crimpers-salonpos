<?php

namespace App\Http\Controllers;

use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffRoleController extends Controller
{
    private function assertAdministrator(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    private function validatePasswordInput(Request $request, string $field = 'login_password', bool $required = false): ?string
    {
        $validated = $request->validate([
            $field => [
                $required ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        return $validated[$field] ?? null;
    }

    private function ensurePasswordDiffersFromIdentity(
        ?string $password,
        ?string $email,
        ?string $mobileNumber,
        string $errorField = 'login_password'
    ): void
    {
        if (
            $password
            && (
                ($email && mb_strtolower($password) === mb_strtolower($email))
                || ($mobileNumber && hash_equals($mobileNumber, $password))
            )
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                $errorField => 'The password cannot be the same as the login email or mobile number.',
            ]);
        }
    }

    private function findRoleLoginUser(StaffRole $role, ?string $email = null, ?string $mobileNumber = null): ?User
    {
        if (!$email && !$mobileNumber) {
            return null;
        }

        return $role->users()->get()->first(function (User $user) use ($email, $mobileNumber) {
            $emailMatches = $email
                && hash_equals((string) $user->email_lookup, User::emailLookupFor($email));
            $mobileMatches = $mobileNumber
                && $user->mobile_number === $mobileNumber;

            return $emailMatches || $mobileMatches;
        });
    }

    public function index()
    {
        $roles = StaffRole::withCount('staff')->latest()->paginate(15);
        return view('staff_roles.index', compact('roles'));
    }

    public function create()
    {
        $this->assertAdministrator();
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
            $rules['email'] = [
                'nullable',
                'email',
                Rule::unique('staff_roles', 'email')->ignore($ignoreRoleId),
                function ($attribute, $value, $fail) use ($ignoreRoleId) {
                    if (
                        $value
                        && StaffRole::withoutGlobalScopes()
                            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])
                            ->when($ignoreRoleId, fn ($query) => $query->where('id', '!=', $ignoreRoleId))
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another role login.');
                    }
                },
                function ($attribute, $value, $fail) use ($ignoreUserId) {
                    if (
                        $value
                        && User::where('email_lookup', User::emailLookupFor((string) $value))
                            ->when($ignoreUserId, fn ($query) => $query->where('id', '!=', $ignoreUserId))
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another login account.');
                    }
                },
            ];
            $rules['mobile_number'] = [
                'nullable',
                'regex:/^[0-9]{1,11}$/',
                Rule::unique('staff_roles', 'mobile_number')->ignore($ignoreRoleId),
                Rule::unique('users', 'mobile_number')->ignore($ignoreUserId),
            ];
        }

        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        $this->assertAdministrator();
        $validated = $this->validateRoleRequest($request);
        $validated['email'] = isset($validated['email']) ? mb_strtolower(trim($validated['email'])) : null;
        $loginPassword = $this->validatePasswordInput(
            $request,
            required: (bool) ($validated['email'] || ($validated['mobile_number'] ?? null))
        );
        $this->ensurePasswordDiffersFromIdentity(
            $loginPassword,
            $validated['email'],
            $validated['mobile_number'] ?? null
        );
        if ($loginPassword && empty($validated['email']) && empty($validated['mobile_number'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Enter a login email or mobile number for this password.',
            ]);
        }

        $role = StaffRole::create($validated);

        if ($loginPassword) {
            $role->password = Hash::make($loginPassword);
            $role->save();
            User::create([
                'name' => $role->name . ' Account',
                'email' => $role->email,
                'mobile_number' => $role->mobile_number,
                'password' => $loginPassword,
                'role' => 'staff',
                'staff_role_id' => $role->id,
                'must_change_password' => false,
            ]);
        }

        return redirect()->route('staff-roles.index')->with('success', 'Role created successfully.');
    }

    public function storeInline(Request $request)
    {
        $this->assertAdministrator();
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
        $this->assertAdministrator();
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        $roleLoginUser = $this->findRoleLoginUser($staffRole, $staffRole->email, $staffRole->mobile_number);
        return view('staff_roles.edit', compact('staffRole', 'roleLoginUser'));
    }

    public function update(Request $request, $id)
    {
        $this->assertAdministrator();
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);

        $oldEmail = $staffRole->email;
        $oldMobileNumber = $staffRole->mobile_number;
        $userToIgnore = $this->findRoleLoginUser($staffRole, $oldEmail, $oldMobileNumber);
        $validated = $this->validateRoleRequest($request, $staffRole->id, $userToIgnore?->id);
        $validated['email'] = isset($validated['email']) ? mb_strtolower(trim($validated['email'])) : null;
        $loginPassword = $this->validatePasswordInput(
            $request,
            required: !$userToIgnore && (bool) ($validated['email'] || ($validated['mobile_number'] ?? null))
        );
        $this->ensurePasswordDiffersFromIdentity(
            $loginPassword,
            $validated['email'],
            $validated['mobile_number'] ?? null
        );
        if ($loginPassword && empty($validated['email']) && empty($validated['mobile_number'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Enter a login email or mobile number for this password.',
            ]);
        }
        if ($userToIgnore && empty($validated['email']) && empty($validated['mobile_number'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'A login account must have an email address or mobile number.',
            ]);
        }

        $staffRole->update($validated);

        $roleUser = $userToIgnore;
        if ($roleUser && ($staffRole->email || $staffRole->mobile_number)) {
            $userUpdate = [
                'name' => $staffRole->name . ' Account',
                'email' => $staffRole->email,
                'mobile_number' => $staffRole->mobile_number,
            ];
            if ($loginPassword) {
                $userUpdate['password'] = $loginPassword;
                $userUpdate['must_change_password'] = false;
                $staffRole->password = Hash::make($loginPassword);
                $staffRole->save();
            }
            $roleUser->update($userUpdate);
        } elseif (!$roleUser && ($staffRole->email || $staffRole->mobile_number)) {
            $staffRole->password = Hash::make($loginPassword);
            $staffRole->save();
            User::create([
                'name' => $staffRole->name . ' Account',
                'email' => $staffRole->email,
                'mobile_number' => $staffRole->mobile_number,
                'password' => $loginPassword,
                'role' => 'staff',
                'staff_role_id' => $staffRole->id,
                'must_change_password' => false,
            ]);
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

    public function resetLoginPassword(Request $request, $id)
    {
        $this->assertAdministrator();
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        $user = $this->findRoleLoginUser($staffRole, $staffRole->email, $staffRole->mobile_number);
        $password = $this->validatePasswordInput($request, 'password', true);

        if (!$user) {
            return back()->withErrors([
                'login_reset' => 'This role does not have a resettable login account.',
            ]);
        }

        $this->ensurePasswordDiffersFromIdentity($password, $user->email, $user->mobile_number, 'password');
        $user->password = $password;
        $user->must_change_password = false;
        $user->save();
        $staffRole->password = Hash::make($password);
        $staffRole->save();

        return back()->with('success', 'Role login password updated by administrator.');
    }

    public function resetUserLoginPassword(Request $request, $id, $userId)
    {
        $this->assertAdministrator();
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);
        $user = $staffRole->users()->findOrFail($userId);
        $password = $this->validatePasswordInput($request, 'password', true);

        $this->ensurePasswordDiffersFromIdentity($password, $user->email, $user->mobile_number, 'password');
        $user->password = $password;
        $user->must_change_password = false;
        $user->save();

        $roleLoginUser = $this->findRoleLoginUser($staffRole, $staffRole->email, $staffRole->mobile_number);
        if ($roleLoginUser?->is($user)) {
            $staffRole->password = Hash::make($password);
            $staffRole->save();
        }

        return back()->with('success', 'User password updated by administrator.');
    }

    public function savePermissions(Request $request, $id)
    {
        $staffRole = StaffRole::withoutGlobalScopes()->findOrFail($id);

        $loginFields = [
            'role_email',
            'role_mobile_number',
            'user_emails',
            'user_mobile_numbers',
            'role_password',
            'role_password_confirmation',
            'user_passwords',
            'user_password_confirmations',
        ];
        $hasLoginChanges = collect($loginFields)->contains(fn ($field) => $request->exists($field));
        if ($hasLoginChanges) {
            $this->assertAdministrator();
        }

        $oldRoleEmail = $staffRole->email;
        $oldRoleMobileNumber = $staffRole->mobile_number;
        $roleUser = $this->findRoleLoginUser($staffRole, $oldRoleEmail, $oldRoleMobileNumber);
        $passwordInputs = $request->validate([
            'role_password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'user_passwords' => ['nullable', 'array'],
            'user_passwords.*' => [
                'nullable',
                'string',
                'min:8',
                function ($attribute, $value, $fail) use ($request, $staffRole) {
                    if (!$value) {
                        return;
                    }
                    preg_match('/^user_passwords\.(\d+)$/', $attribute, $matches);
                    $userId = (int) ($matches[1] ?? 0);
                    if (!$staffRole->users()->whereKey($userId)->exists()) {
                        $fail('The selected user does not belong to this role.');
                        return;
                    }
                    if (!hash_equals((string) $value, (string) $request->input("user_password_confirmations.{$userId}", ''))) {
                        $fail('The password confirmation does not match.');
                    }
                },
            ],
            'user_password_confirmations' => ['nullable', 'array'],
            'user_password_confirmations.*' => ['nullable', 'string'],
        ]);
        $rules = [];

        if ($request->exists('role_email')) {
            $rules['role_email'] = [
                'nullable',
                'email',
                Rule::unique('staff_roles', 'email')->ignore($staffRole->id),
                function ($attribute, $value, $fail) use ($staffRole) {
                    if (
                        $value
                        && StaffRole::withoutGlobalScopes()
                            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])
                            ->where('id', '!=', $staffRole->id)
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another role login.');
                    }
                },
                function ($attribute, $value, $fail) use ($roleUser) {
                    if (
                        $value
                        && User::where('email_lookup', User::emailLookupFor((string) $value))
                            ->when($roleUser, fn ($query) => $query->where('id', '!=', $roleUser->id))
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another login account.');
                    }
                },
            ];
        }

        if ($request->exists('role_mobile_number')) {
            $rules['role_mobile_number'] = [
                'nullable',
                'regex:/^[0-9]{1,11}$/',
                Rule::unique('staff_roles', 'mobile_number')->ignore($staffRole->id),
                Rule::unique('users', 'mobile_number')->ignore($roleUser?->id),
            ];
        }

        if ($request->exists('user_emails')) {
            $rules['user_emails'] = ['array'];
            $rules['user_emails.*'] = [
                'nullable',
                'email',
                function ($attribute, $value, $fail) use ($staffRole) {
                    if (!$value) {
                        return;
                    }
                    preg_match('/^user_emails\.(\d+)$/', $attribute, $matches);
                    $userId = (int) ($matches[1] ?? 0);
                    if (!$staffRole->users()->whereKey($userId)->exists()) {
                        $fail('The selected user does not belong to this role.');
                        return;
                    }
                    if (
                        User::where('email_lookup', User::emailLookupFor((string) $value))
                            ->where('id', '!=', $userId)
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another login account.');
                        return;
                    }
                    if (StaffRole::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])->exists()) {
                        $fail('This email is already assigned to another role login.');
                    }
                },
            ];
        }

        if ($request->exists('user_mobile_numbers')) {
            $rules['user_mobile_numbers'] = ['array'];
            $rules['user_mobile_numbers.*'] = [
                'nullable',
                'regex:/^[0-9]{1,11}$/',
                function ($attribute, $value, $fail) use ($staffRole) {
                    if (!$value) {
                        return;
                    }
                    preg_match('/^user_mobile_numbers\.(\d+)$/', $attribute, $matches);
                    $userId = (int) ($matches[1] ?? 0);
                    if (!$staffRole->users()->whereKey($userId)->exists()) {
                        $fail('The selected user does not belong to this role.');
                        return;
                    }
                    if (User::where('mobile_number', $value)->where('id', '!=', $userId)->exists()) {
                        $fail('This mobile number is already assigned to another login account.');
                        return;
                    }
                    if (StaffRole::withoutGlobalScopes()->where('mobile_number', $value)->exists()) {
                        $fail('This mobile number is already assigned to another role login.');
                    }
                },
            ];
        }

        $validated = $request->validate($rules);
        $roleIdentitySubmitted = $request->exists('role_email') || $request->exists('role_mobile_number');
        $roleEmail = $request->exists('role_email')
            ? (isset($validated['role_email']) ? mb_strtolower(trim($validated['role_email'])) : null)
            : $oldRoleEmail;
        $roleMobileNumber = $request->exists('role_mobile_number')
            ? ($validated['role_mobile_number'] ?? null)
            : $oldRoleMobileNumber;
        $rolePassword = $passwordInputs['role_password'] ?? null;

        if ($roleIdentitySubmitted && $roleUser && !$roleEmail && !$roleMobileNumber) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'role_email' => 'A login account must have an email address or mobile number.',
            ]);
        }
        if ($roleIdentitySubmitted && !$roleUser && ($roleEmail || $roleMobileNumber) && !$rolePassword) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'role_password' => 'An administrator must set a password for the role login.',
            ]);
        }
        if ($rolePassword && !$roleEmail && !$roleMobileNumber) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'role_email' => 'Enter a login email or mobile number for this password.',
            ]);
        }
        $this->ensurePasswordDiffersFromIdentity($rolePassword, $roleEmail, $roleMobileNumber, 'role_password');

        $emails = $validated['user_emails'] ?? [];
        $mobileNumbers = $validated['user_mobile_numbers'] ?? [];
        $userPasswords = $passwordInputs['user_passwords'] ?? [];
        $individualIdentityUpdates = [];
        foreach (array_unique(array_merge(array_keys($emails), array_keys($mobileNumbers), array_keys($userPasswords))) as $userId) {
            $user = $staffRole->users()->findOrFail($userId);
            $email = array_key_exists($userId, $emails)
                ? (isset($emails[$userId]) ? mb_strtolower(trim($emails[$userId])) : null)
                : $user->email;
            $mobileNumber = array_key_exists($userId, $mobileNumbers)
                ? ($mobileNumbers[$userId] ?: null)
                : $user->mobile_number;

            if (!$email && !$mobileNumber) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'user_emails.' . $userId => 'A login account must have an email address or mobile number.',
                ]);
            }

            $password = $userPasswords[$userId] ?? null;
            $this->ensurePasswordDiffersFromIdentity($password, $email, $mobileNumber, 'user_passwords.' . $userId);
            $individualIdentityUpdates[] = [$user, $email, $mobileNumber, $password];
        }

        // 1. Update Permissions & Branch Assignment
        $branchId = $request->role_branch_id === 'all' ? null : $request->role_branch_id;

        $staffRole->update([
            'permissions' => $request->input('permissions', []),
            'branch_id' => $branchId
        ]);

        // 2. Sync branch_id with ALL Users assigned to this role
        // This ensures staff members instantly move to the new branch assignment.
        User::where('staff_role_id', $staffRole->id)->update(['branch_id' => $branchId]);

        // 3. Sync the optional shared role login.
        if ($roleIdentitySubmitted) {
            $staffRole->email = $roleEmail;
            $staffRole->mobile_number = $roleMobileNumber;
            $staffRole->save();

            if ($roleUser) {
                $roleUser->email = $roleEmail;
                $roleUser->mobile_number = $roleMobileNumber;
                if ($rolePassword) {
                    $roleUser->password = $rolePassword;
                    $roleUser->must_change_password = false;
                    $staffRole->password = Hash::make($rolePassword);
                }
                $roleUser->save();
            } elseif ($roleEmail || $roleMobileNumber) {
                $staffRole->password = Hash::make($rolePassword);
                $staffRole->save();
                User::create([
                    'name' => $staffRole->name . ' Account',
                    'email' => $roleEmail,
                    'mobile_number' => $roleMobileNumber,
                    'password' => $rolePassword,
                    'role' => 'staff',
                    'staff_role_id' => $staffRole->id,
                    'branch_id' => $branchId,
                    'must_change_password' => false,
                ]);
            }
        }

        // 4. Sync individual login identifiers.
        foreach ($individualIdentityUpdates as [$user, $email, $mobileNumber, $password]) {
            $oldEmail = $user->email;
            $user->email = $email;
            $user->mobile_number = $mobileNumber;
            if ($password) {
                $user->password = $password;
                $user->must_change_password = false;
            }
            $user->save();

            $staff = $user->staff()->withoutGlobalScopes()->first();
            if ($staff && $email !== $oldEmail) {
                $staff->email = $email;
                $staff->save();
            }
        }

        return redirect()->back()->with('success', 'Business settings and user logins updated for ' . $staffRole->name);
    }

    public function destroy($id)
    {
        $this->assertAdministrator();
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
