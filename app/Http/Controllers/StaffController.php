<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffShift;
use App\Models\LeaveRequest;
use App\Models\UpsellPerformance;
use App\Models\Service;
use App\Models\StaffRole;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\User;
use App\Models\ServicePackage;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $staff = Staff::with(['role', 'services'])->latest()->paginate(12);
        return view('staff.index', compact('staff'));
    }

    public function create()
    {
        $services = Service::all();
        $roles = StaffRole::all();
        $assignedRoleIds = Staff::withoutGlobalScopes()
            ->whereNotNull('staff_role_id')
            ->pluck('staff_role_id')
            ->all();
        $currentBranch = Branch::find(session('current_branch_id', auth()->user()->branch_id ?? 1));

        return view('staff.create', compact('services', 'roles', 'assignedRoleIds', 'currentBranch'));
    }

    private function roleAssignmentRule(?int $staffId = null): array
    {
        $uniqueRule = Rule::unique('staff', 'staff_role_id');
        if ($staffId !== null) {
            $uniqueRule->ignore($staffId);
        }

        return ['nullable', 'exists:staff_roles,id', $uniqueRule];
    }

    private function staffEmailExists(string $email, ?int $ignoreStaffId = null): bool
    {
        $normalized = mb_strtolower(trim($email));
        return Staff::withoutGlobalScopes()
            ->whereNotNull('email')
            ->get()
            ->contains(function (Staff $staff) use ($normalized, $ignoreStaffId) {
                if ($ignoreStaffId && $staff->id === $ignoreStaffId) {
                    return false;
                }
                return mb_strtolower(trim((string) $staff->email)) === $normalized;
            });
    }

    private function ensureLoginPasswordDiffersFromIdentity(?string $password, ?string $email, ?string $mobileNumber): void
    {
        if (
            $password
            && (
                ($email && mb_strtolower($password) === mb_strtolower($email))
                || ($mobileNumber && hash_equals($mobileNumber, $password))
            )
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => 'The password cannot be the same as the login email or mobile number.',
            ]);
        }
    }

    public function store(Request $request)
    {
        if ($request->exists('email') || $request->exists('mobile_number') || $request->exists('password')) {
            abort_unless(auth()->user()?->isAdmin(), 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'required|date',
            'phone' => 'required|string',
            'emergency_number' => 'required|string',
            'cnic' => 'required|string',
            'address' => 'required|string',
            'salary' => 'required|numeric|min:0',
            'employee_type' => 'nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                function ($attribute, $value, $fail) {
                    if ($value && User::where('email_lookup', User::emailLookupFor((string) $value))->exists()) {
                        $fail('This email is already assigned to another login account.');
                        return;
                    }
                    if ($value && StaffRole::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])->exists()) {
                        $fail('This email is already assigned to a role login.');
                    }
                },
                function ($attribute, $value, $fail) {
                    if ($value && $this->staffEmailExists((string) $value)) {
                        $fail('This email is already assigned to another employee.');
                    }
                },
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'mobile_number' => [
                'nullable',
                'regex:/^[0-9]{11}$/',
                Rule::unique('users', 'mobile_number'),
                Rule::unique('staff_roles', 'mobile_number'),
            ],
            'staff_role_id' => $this->roleAssignmentRule(),
            'status' => 'nullable|boolean',
            'module_access' => 'nullable|array',
        ], [
            'staff_role_id.unique' => 'This role is already assigned to another employee. Each employee must have a unique role.',
            'mobile_number.regex' => 'Enter a mobile number with exactly 11 digits (numbers only).',
        ]);

        $loginEmail = isset($validated['email']) ? mb_strtolower(trim($validated['email'])) : null;
        $loginMobile = $validated['mobile_number'] ?? null;
        if ($loginEmail) {
            $validated['email'] = $loginEmail;
        }
        $loginPassword = $validated['password'] ?? null;
        $this->ensureLoginPasswordDiffersFromIdentity($loginPassword, $loginEmail, $loginMobile);
        if ($loginPassword && !$loginEmail && !$loginMobile) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Enter a login email or mobile number for this password.',
            ]);
        }
        if (($loginEmail || $loginMobile) && !$loginPassword) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => 'An administrator must set a password for the login account.',
            ]);
        }
        $hasModuleAccess = $request->boolean('module_access.pos')
            || $request->boolean('module_access.payment')
            || $request->boolean('module_access.pos_review');
        if (($loginEmail || $loginMobile) && empty($validated['staff_role_id']) && !$hasModuleAccess) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'staff_role_id' => 'Assign a role before creating a login account.',
            ]);
        }

        if (empty($validated['employee_type']) && !empty($validated['staff_role_id'])) {
            $assignedRole = StaffRole::withoutGlobalScopes()->find($validated['staff_role_id']);
            $validated['employee_type'] = $assignedRole?->employee_type;
        }

        $validated['hourly_rate'] = 0;
        $validated['base_salary'] = $validated['salary'] ?? 0;
        $validated['commission_per_customer'] = 0;
        $validated['commission_per_service'] = $request->input('commission_per_service', 10);
        $validated['total_earned_commission'] = 0;
        $validated['rating_total'] = 0;
        $validated['rating_count'] = 0;
        $validated['hiring_date'] = now();
        $validated['shift_start'] = '00:00:00';
        $validated['shift_end'] = '23:59:59';

        unset($validated['mobile_number'], $validated['password']);

        $staff = Staff::create($validated);
        
        // Assign all services to the employee by default
        $services = \App\Models\Service::pluck('id')->toArray();
        $staff->services()->sync($services);
        
        UpsellPerformance::create(['staff_id' => $staff->id]);

        // Create a User login account when an email or mobile number is provided
        $user = null;
        if ($loginEmail || $loginMobile) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $loginEmail,
                'mobile_number' => $loginMobile,
                'password' => $loginPassword,
                'role' => 'staff',
                'staff_role_id' => $validated['staff_role_id'] ?? null,
                'branch_id' => $staff->branch_id,
                'must_change_password' => false,
            ]);
            $staff->update(['user_id' => $user->id]);
            $msg = 'Staff member added and login account created.';
        } else {
            $msg = 'Staff member added (No login account created).';
        }

        $this->syncPosModulePermissions($staff, $user, $request);

        return redirect()->route('staff.index')->with('success', $msg);
    }

    private function syncPosModulePermissions(Staff $staff, ?User $user, Request $request): void
    {
        if (!$request->boolean('module_access_submitted')) {
            return;
        }

        $desired = [
            'pos' => $request->boolean('module_access.pos') ? '1' : '0',
            'payment' => $request->boolean('module_access.payment') ? '1' : '0',
            'pos_review' => $request->boolean('module_access.pos_review') ? '1' : '0',
        ];

        $role = $staff->staff_role_id
            ? StaffRole::withoutGlobalScopes()->find($staff->staff_role_id)
            : null;

        if ($role) {
            $perms = is_array($role->permissions) ? $role->permissions : [];
            $changed = false;
            foreach ($desired as $mod => $val) {
                $current = (isset($perms[$mod]['access']) && $perms[$mod]['access'] == '1') ? '1' : '0';
                if ($current !== $val) {
                    $changed = true;
                    break;
                }
            }

            if (!$changed) {
                return;
            }

            foreach ($desired as $mod => $val) {
                if ($val === '1') {
                    $perms[$mod]['access'] = '1';
                } else {
                    unset($perms[$mod]['access']);
                }
            }

            $isShared = Staff::withoutGlobalScopes()
                ->where('staff_role_id', $role->id)
                ->where('id', '!=', $staff->id)
                ->exists();

            if ($isShared) {
                $customRole = StaffRole::create([
                    'name' => $staff->name . ' Role (' . $staff->id . ')',
                    'description' => 'Custom role for ' . $staff->name,
                    'employee_type' => $role->employee_type,
                    'permissions' => $perms,
                    'branch_id' => $staff->branch_id,
                ]);
                $staff->update(['staff_role_id' => $customRole->id]);
                if ($user) {
                    $user->update(['staff_role_id' => $customRole->id]);
                }
            } else {
                $role->update(['permissions' => $perms]);
            }
            return;
        }

        if (in_array('1', $desired, true)) {
            $perms = [];
            foreach ($desired as $mod => $val) {
                if ($val === '1') {
                    $perms[$mod]['access'] = '1';
                }
            }
            $newRole = StaffRole::create([
                'name' => $staff->name . ' Role (' . $staff->id . ')',
                'description' => 'Custom role for ' . $staff->name,
                'employee_type' => $staff->employee_type,
                'permissions' => $perms,
                'branch_id' => $staff->branch_id,
            ]);
            $staff->update(['staff_role_id' => $newRole->id]);
            if ($user) {
                $user->update(['staff_role_id' => $newRole->id]);
            }
        }
    }

    public function show(Staff $staff)
    {
        $attendances = $staff->attendances()->latest()->paginate(10);
        $shifts = $staff->shifts()->latest()->paginate(10);
        $leaveRequests = $staff->leaveRequests()->latest()->paginate(10);
        $upsellPerformance = $staff->upsellPerformance;
        $serviceHistory = $this->serviceHistoryQuery($staff)
            ->latest()
            ->paginate(10, ['*'], 'service_history_page');

        $monthlyHours = $staff->attendances()
            ->whereYear('attendance_date', now()->year)
            ->whereMonth('attendance_date', now()->month)
            ->sum('check_out_time') - $staff->attendances()
                ->whereYear('attendance_date', now()->year)
                ->whereMonth('attendance_date', now()->month)
                ->sum('check_in_time');

        return view('staff.show', compact(
            'staff',
            'attendances',
            'shifts',
            'leaveRequests',
            'upsellPerformance',
            'monthlyHours',
            'serviceHistory'
        ));
    }

    public function myServiceHistory()
    {
        $user = auth()->user();
        $staff = $user->resolveStaffProfile();
        if (!$staff && $user->staff_role_id) {
            $staff = Staff::withoutGlobalScopes()
                ->where('staff_role_id', $user->staff_role_id)
                ->first();
        }
        abort_unless($staff, 404, 'No employee profile is linked to this account.');

        $serviceHistory = $this->serviceHistoryQuery($staff)
            ->latest()
            ->paginate(15);

        return view('staff.my-service-history', compact('staff', 'serviceHistory'));
    }

    private function serviceHistoryQuery(Staff $staff)
    {
        return Invoice::with(['customer', 'items.itemizable', 'staffCommissions'])
            ->where(function ($query) use ($staff) {
                $query->where('staff_id', $staff->id)
                    ->orWhereHas('staffCommissions', fn ($commissionQuery) => $commissionQuery->where('staff_id', $staff->id));
            })
            ->whereHas('items', function ($itemQuery) {
                $itemQuery->whereIn('itemizable_type', [Service::class, ServicePackage::class]);
            });
    }

    public function edit(Staff $staff)
    {
        $staff->load('user');
        $services = Service::all();
        $roles = StaffRole::all();
        $assignedRoleIds = Staff::withoutGlobalScopes()
            ->where('id', '!=', $staff->id)
            ->whereNotNull('staff_role_id')
            ->pluck('staff_role_id')
            ->all();
        return view('staff.edit', compact('staff', 'services', 'roles', 'assignedRoleIds'));
    }

    public function update(Request $request, Staff $staff)
    {
        $staff->loadMissing('user');
        $linkedUser = $staff->user_id
            ? User::find($staff->user_id)
            : ($staff->email
                ? User::where('email_lookup', User::emailLookupFor((string) $staff->email))->first()
                : null);

        if ($request->exists('email') || $request->exists('mobile_number') || $request->exists('password')) {
            abort_unless(auth()->user()?->isAdmin(), 403);
        }

        $ignoreUserId = $linkedUser?->id;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'date_of_birth' => 'required|date',
            'phone' => 'required|string',
            'emergency_number' => 'required|string',
            'cnic' => 'required|string',
            'address' => 'required|string',
            'salary' => 'required|numeric|min:0',
            'employee_type' => 'nullable|string|max:255',
            'email' => [
                'nullable',
                'email',
                function ($attribute, $value, $fail) use ($ignoreUserId) {
                    if (
                        $value
                        && User::where('email_lookup', User::emailLookupFor((string) $value))
                            ->when($ignoreUserId, fn ($query) => $query->where('id', '!=', $ignoreUserId))
                            ->exists()
                    ) {
                        $fail('This email is already assigned to another login account.');
                        return;
                    }
                    if ($value && StaffRole::withoutGlobalScopes()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])->exists()) {
                        $fail('This email is already assigned to a role login.');
                    }
                },
                function ($attribute, $value, $fail) use ($staff) {
                    if ($value && $this->staffEmailExists((string) $value, $staff->id)) {
                        $fail('This email is already assigned to another employee.');
                    }
                },
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'mobile_number' => [
                'nullable',
                'regex:/^[0-9]{11}$/',
                Rule::unique('users', 'mobile_number')->ignore($ignoreUserId),
                Rule::unique('staff_roles', 'mobile_number'),
            ],
            'staff_role_id' => $this->roleAssignmentRule($staff->id),
            'status' => 'nullable|boolean',
            'commission_per_service' => 'nullable|numeric|min:0|max:100',
        ], [
            'staff_role_id.unique' => 'This role is already assigned to another employee. Each employee must have a unique role.',
            'mobile_number.regex' => 'Enter a mobile number with exactly 11 digits (numbers only).',
        ]);

        $emailWasSubmitted = $request->exists('email');
        $mobileWasSubmitted = $request->exists('mobile_number');
        $loginEmail = $emailWasSubmitted
            ? (isset($validated['email']) ? mb_strtolower(trim($validated['email'])) : null)
            : $linkedUser?->email;
        $loginMobile = $mobileWasSubmitted
            ? ($validated['mobile_number'] ?? null)
            : $linkedUser?->mobile_number;
        $loginPassword = $validated['password'] ?? null;
        $this->ensureLoginPasswordDiffersFromIdentity($loginPassword, $loginEmail, $loginMobile);
        if ($loginPassword && !$loginEmail && !$loginMobile) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Enter a login email or mobile number for this password.',
            ]);
        }
        if ($emailWasSubmitted) {
            $validated['email'] = $loginEmail;
        }

        if ($linkedUser && $emailWasSubmitted && $mobileWasSubmitted && !$loginEmail && !$loginMobile) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'A login account must have an email address or mobile number.',
            ]);
        }

        $hasModuleAccess = $request->boolean('module_access.pos')
            || $request->boolean('module_access.payment')
            || $request->boolean('module_access.pos_review');
        if (
            !$linkedUser
            && ($loginEmail || $loginMobile)
            && empty($validated['staff_role_id'])
            && !$hasModuleAccess
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'staff_role_id' => 'Assign a role before creating a login account.',
            ]);
        }
        if (!$linkedUser && ($loginEmail || $loginMobile) && !$loginPassword) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'password' => 'An administrator must set a password for the login account.',
            ]);
        }

        if (empty($validated['employee_type']) && !empty($validated['staff_role_id'])) {
            $assignedRole = StaffRole::withoutGlobalScopes()->find($validated['staff_role_id']);
            $validated['employee_type'] = $assignedRole?->employee_type;
        }

        $validated['status'] = $request->has('status') ? true : ($staff->status ?? true);
        if (isset($validated['salary'])) {
            $validated['base_salary'] = $validated['salary'];
        }

        unset($validated['mobile_number'], $validated['password']);

        $staff->update($validated);
        
        // Ensure all services are assigned to the employee
        $services = \App\Models\Service::pluck('id')->toArray();
        $staff->services()->sync($services);

        // Sync or create the linked User login account
        $syncedUser = $linkedUser;
        if ($linkedUser) {
            $userUpdate = [
                'name' => $validated['name'],
                'staff_role_id' => $validated['staff_role_id'] ?? null,
            ];
            if ($emailWasSubmitted) {
                $userUpdate['email'] = $loginEmail;
            }
            if ($mobileWasSubmitted) {
                $userUpdate['mobile_number'] = $loginMobile;
            }
            if ($loginPassword) {
                $userUpdate['password'] = $loginPassword;
                $userUpdate['must_change_password'] = false;
            }
            $linkedUser->update($userUpdate);
            if (!$staff->user_id) {
                $staff->update(['user_id' => $linkedUser->id]);
            }
        } elseif ($loginEmail || $loginMobile) {
            $syncedUser = User::create([
                'name' => $validated['name'],
                'email' => $loginEmail,
                'mobile_number' => $loginMobile,
                'password' => $loginPassword,
                'role' => 'staff',
                'staff_role_id' => $validated['staff_role_id'] ?? null,
                'branch_id' => $staff->branch_id,
                'must_change_password' => false,
            ]);
            $staff->update(['user_id' => $syncedUser->id]);
        }

        $this->syncPosModulePermissions($staff, $syncedUser, $request);

        return redirect()->route('staff.index')->with('success', 'Staff member updated.');
    }

    public function resetLoginPassword(Request $request, Staff $staff)
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $staff->loadMissing('user');
        $user = $staff->user;
        if (!$user && $staff->email) {
            $user = User::where('email_lookup', User::emailLookupFor((string) $staff->email))->first();
        }

        if (!$user) {
            return back()->withErrors([
                'login_reset' => 'This employee does not have a resettable login account.',
            ]);
        }

        $this->ensureLoginPasswordDiffersFromIdentity(
            $validated['password'],
            $user->email,
            $user->mobile_number
        );
        $user->password = $validated['password'];
        $user->must_change_password = false;
        $user->save();

        return back()->with('success', 'Login password updated by administrator.');
    }

    public function destroy(Staff $staff)
    {
        $staff->attendances()->delete();
        $staff->shifts()->delete();
        $staff->leaveRequests()->delete();
        if ($staff->upsellPerformance) {
            $staff->upsellPerformance->delete();
        }
        $staff->services()->detach();

        $staff->delete();
        return redirect()->route('staff.index')->with('success', 'Staff member and all their records successfully deleted.');
    }

    public function attendance(Request $request, Staff $staff = null)
    {
        if ($staff) {
            $records = $staff->attendances()->with('branch')->latest('attendance_date')->paginate(15);
            return view('staff.attendance', compact('staff', 'records'));
        }

        $validated = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => [
                'nullable',
                'date',
                function ($attribute, $value, $fail) use ($request) {
                    if ($value && $request->filled('date_from') && $value < $request->input('date_from')) {
                        $fail('The end date must be on or after the start date.');
                    }
                },
            ],
            'branch_id' => 'nullable|integer|exists:branches,id',
            'branch_match_status' => 'nullable|in:at_branch,outside_branch,unavailable',
        ]);
        $isAdmin = auth()->user()->isAdmin();
        $query = $isAdmin
            ? StaffAttendance::withoutGlobalScopes()
            : StaffAttendance::query();
        $query->with([
            'staff' => $isAdmin ? fn ($staffQuery) => $staffQuery->withoutGlobalScopes() : fn ($staffQuery) => $staffQuery,
            'branch',
        ]);

        if (!empty($validated['date_from'])) {
            $query->whereDate('attendance_date', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('attendance_date', '<=', $validated['date_to']);
        }
        if ($isAdmin && !empty($validated['branch_id'])) {
            $query->where('branch_id', $validated['branch_id']);
        }
        if (!empty($validated['branch_match_status'])) {
            $query->where('branch_match_status', $validated['branch_match_status']);
        }

        $records = $query->orderBy('attendance_date', 'desc')
            ->orderBy('staff_id')
            ->get();

        $branches = $isAdmin ? Branch::where('is_active', true)->get() : collect();

        return view('staff.attendance-all', compact('records', 'branches', 'isAdmin'));
    }

    public function recordAttendance(Request $request)
    {
        $validated = $request->validate([
            'staff_id' => 'required|exists:staff,id',
            'attendance_date' => 'nullable|date',
            'status' => 'required|in:present,absent,late,half_day,leave',
        ]);

        // Default to today if no date provided
        $date = $validated['attendance_date'] ?? now()->format('Y-m-d');

        StaffAttendance::updateOrCreate(
            ['staff_id' => $validated['staff_id'], 'attendance_date' => $date],
            ['staff_id' => $validated['staff_id'], 'attendance_date' => $date, 'status' => $validated['status']]
        );

        return redirect()->back()->with('success', 'Attendance recorded for ' . now()->parse($date)->format('M d, Y') . '.');
    }

    public function syncOfflineAttendance(Request $request, AttendanceService $attendanceService)
    {
        $validated = $request->validate([
            'records' => 'required|array|min:1',
            'records.*.captured_at' => 'required|date',
            'records.*.latitude' => 'nullable|numeric|between:-90,90',
            'records.*.longitude' => 'nullable|numeric|between:-180,180',
            'records.*.location_address' => 'nullable|string|max:500',
            'records.*.location_missing' => 'nullable|boolean',
            'records.*.location_status' => 'nullable|string|max:50',
            'records.*.email' => 'nullable|email',
        ]);

        $user = auth()->user();
        $results = [];

        foreach ($validated['records'] as $record) {
            if (!empty($record['email']) && strcasecmp((string) $record['email'], (string) $user->email) !== 0) {
                $results[] = [
                    'captured_at' => $record['captured_at'],
                    'status' => 'email_mismatch_skipped',
                ];
                continue;
            }

            $res = $attendanceService->recordLoginAttendance($user, $record, true);
            $results[] = [
                'captured_at' => $record['captured_at'],
                'status' => $res['status'],
                'attendance_id' => $res['attendance']?->id,
            ];
        }

        return response()->json([
            'message' => 'Offline attendance sync processed.',
            'results' => $results,
        ]);
    }

    public function storeShiftInline(Request $request, Staff $staff)
    {
        $validated = $request->validate([
            'shift_date' => 'required|date',
            'shift_type' => 'required|in:morning,afternoon,evening,full_day',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'break_duration' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
        ]);

        $staff->shifts()->create($validated);

        return redirect()->route('staff.show', $staff)->with('success', 'Shift scheduled successfully.');
    }

    public function rate(Request $request, Staff $staff)
    {
        $request->validate(['rating' => 'required|numeric|min:1|max:5']);
        $staff->update(['rating' => $request->rating]);
        return redirect()->back()->with('success', 'Rating updated!');
    }

    public function shifts(Staff $staff)
    {
        $shifts = $staff->shifts()->paginate(15);
        return view('staff.shifts', compact('staff', 'shifts'));
    }

    public function createShift(Staff $staff)
    {
        return view('staff.create-shift', compact('staff'));
    }

    public function storeShift(Request $request, Staff $staff)
    {
        $validated = $request->validate([
            'shift_date' => 'required|date',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'shift_type' => 'required|in:morning,afternoon,evening,full_day',
            'break_duration' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $staff->shifts()->create($validated);

        return redirect()->route('staff.shifts', $staff)->with('success', 'Shift scheduled.');
    }

    public function leaveRequests(Staff $staff = null)
    {
        if ($staff) {
            $requests = $staff->leaveRequests()->paginate(12);
            return view('staff.leave-requests', compact('staff', 'requests'));
        }
        $requests = LeaveRequest::with('staff')->where('status', 'pending')->paginate(15);
        return view('staff.leave-requests-all', compact('requests'));
    }

    public function requestLeave(Staff $staff)
    {
        return view('staff.request-leave', compact('staff'));
    }

    public function storeLeaveRequest(Request $request, Staff $staff)
    {
        $validated = $request->validate([
            'leave_type' => 'required|in:sick,vacation,personal,unpaid',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'nullable|string',
        ]);

        $staff->leaveRequests()->create([
            ...$validated,
            'status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Leave request submitted.');
    }

    public function approveLeave(LeaveRequest $leave)
    {
        $leave->update([
            'status' => 'approved',
            'approved_by' => Auth::id() ?? 1,
            'approved_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Leave request approved.');
    }

    public function rejectLeave(LeaveRequest $leave)
    {
        $leave->update(['status' => 'rejected']);
        return redirect()->back()->with('success', 'Leave request rejected.');
    }

    public function salaryDashboard()
    {
        $staff = Staff::all();
        return view('staff.salary-dashboard', compact('staff'));
    }

    public function salaryPerformance(Staff $staff)
    {
        $invoices = \App\Models\Invoice::where('staff_id', $staff->id)
            ->with(['customer', 'items.itemizable'])
            ->latest()
            ->paginate(15, ['*'], 'invoices_page');

        $staffExpenses = \App\Models\Expense::where('staff_id', $staff->id)
            ->latest()
            ->paginate(10, ['*'], 'expenses_page');

        return view('staff.salary-performance', compact('staff', 'invoices', 'staffExpenses'));
    }

    public function paySalary(Staff $staff)
    {
        $base          = (float) ($staff->base_salary ?? 0);
        $comm          = (float) ($staff->total_earned_commission ?? 0);
        $adv           = $staff->current_cycle_advances;
        $ded           = $staff->current_cycle_deductions;
        $dailyBasePaid = $staff->current_cycle_daily_base_salaries;
        $dailyCount    = $staff->current_cycle_daily_salaries_count;
        $absentDed     = $staff->current_cycle_absent_deductions;
        $absentDays    = $staff->current_cycle_absent_days;
        $netPaid       = $staff->net_salary_payable;

        // Record the expense in the expenses history
        \App\Models\Expense::create([
            'branch_id' => auth()->user()->branch_id ?? 1,
            'expense_type' => 'staff',
            'category' => 'full_salary',
            'staff_id' => $staff->id,
            'description' => "Full Salary Paid to " . $staff->name . " (Base: PKR " . number_format($base, 2) . 
                             ", Commission: PKR " . number_format($comm, 2) . 
                             ", Daily Base Paid ({$dailyCount} days): PKR " . number_format($dailyBasePaid, 2) . 
                             ", Absent Deductions ({$absentDays} days): PKR " . number_format($absentDed, 2) . 
                             ", Advances: PKR " . number_format($adv, 2) . 
                             ", Deductions: PKR " . number_format($ded, 2) . 
                             ", Net Paid: PKR " . number_format($netPaid, 2) . ")",
            'amount' => $netPaid,
            'deducted_from_drawer' => false,
            'user_id' => auth()->id() ?? 1,
        ]);

        $staff->update([
            'total_earned_commission' => 0,
            'last_paid_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Salary successfully marked as Paid. Commissions and work days have been reset for the new cycle!');
    }
}
