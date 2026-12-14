<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\StaffRole;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmployeeRoleAttendanceTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_admin_can_create_role_inline_with_employee_type_and_permissions(): void
    {
        $response = $this->actingAs($this->admin)
            ->postJson(route('staff-roles.store-inline'), [
                'name' => 'Senior Colorist',
                'description' => 'Handles coloring services',
                'employee_type' => 'Full-time',
                'permissions' => [
                    'pos' => ['access' => '1'],
                    'appointments' => ['view' => '1'],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('role.name', 'Senior Colorist')
            ->assertJsonPath('role.employee_type', 'Full-time')
            ->assertJsonPath('role.employee_type_label', 'Full-time');

        $role = StaffRole::withoutGlobalScopes()->first();
        $this->assertNotNull($role);
        $this->assertSame('Senior Colorist', $role->name);
        $this->assertSame('Full-time', $role->employee_type);
        $this->assertSame('1', $role->permissions['pos']['access'] ?? null);

        // Appears on standalone Roles page
        $this->actingAs($this->admin)
            ->get(route('staff-roles.index'))
            ->assertOk()
            ->assertSee('Senior Colorist')
            ->assertSee('Full-time');
    }

    public function test_non_admin_without_permission_cannot_create_role_or_employee(): void
    {
        $role = StaffRole::create([
            'name' => 'Basic Staff',
            'employee_type' => 'Part-time',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $staffUser = User::create([
            'name' => 'Staff User',
            'email' => 'staff@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($staffUser)
            ->postJson(route('staff-roles.store-inline'), [
                'name' => 'Unauthorized Role',
            ])
            ->assertStatus(403);

        $this->actingAs($staffUser)
            ->post(route('staff.store'), [
                'name' => 'Should Fail',
            ])
            ->assertStatus(403);
    }

    public function test_admin_can_create_employee_with_role_employee_type_and_login_credentials(): void
    {
        $role = StaffRole::create([
            'name' => 'Unique Stylist Role',
            'employee_type' => 'Full-time',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $response = $this->actingAs($this->admin)->post(route('staff.store'), [
            'name' => 'Ayesha Khan',
            'date_of_birth' => '1996-05-12',
            'phone' => '03001234567',
            'emergency_number' => '03007654321',
            'cnic' => '35202-1234567-1',
            'address' => 'Gulberg III, Lahore',
            'salary' => 45000,
            'staff_role_id' => $role->id,
            'email' => 'ayesha@crimpers.test',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
            'commission_per_service' => 15,
        ]);

        $response->assertRedirect(route('staff.index'));

        $staff = Staff::withoutGlobalScopes()->first();
        $user = User::where('email', 'ayesha@crimpers.test')->first();

        $this->assertNotNull($staff);
        $this->assertNotNull($user);
        $this->assertSame($user->id, $staff->user_id);
        $this->assertSame($role->id, $staff->staff_role_id);
        $this->assertSame('Full-time', $staff->employee_type);
        $this->assertSame($role->id, $user->staff_role_id);
        $this->assertTrue($user->hasPermission('pos', 'access'));
        $this->assertFalse($user->hasPermission('staff', 'create'));
    }

    public function test_a_role_cannot_be_assigned_to_a_second_employee(): void
    {
        $role = StaffRole::create([
            'name' => 'Exclusive Stylist Role',
            'employee_type' => 'Full-time',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $firstEmployee = [
            'name' => 'First Stylist',
            'date_of_birth' => '1996-05-12',
            'phone' => '03001234567',
            'emergency_number' => '03007654321',
            'cnic' => '35202-1234567-1',
            'address' => 'Lahore',
            'salary' => 45000,
            'staff_role_id' => $role->id,
        ];

        $this->actingAs($this->admin)
            ->post(route('staff.store'), $firstEmployee)
            ->assertRedirect(route('staff.index'));

        $this->actingAs($this->admin)
            ->get(route('staff.create'))
            ->assertOk()
            ->assertSee('Already assigned');

        $secondEmployee = array_merge($firstEmployee, [
            'name' => 'Second Stylist',
            'phone' => '03009998877',
            'cnic' => '35202-7654321-1',
        ]);

        $this->actingAs($this->admin)
            ->from(route('staff.create'))
            ->post(route('staff.store'), $secondEmployee)
            ->assertRedirect(route('staff.create'))
            ->assertSessionHasErrors('staff_role_id');

        $this->assertSame(
            1,
            Staff::withoutGlobalScopes()->where('staff_role_id', $role->id)->count()
        );
    }

    public function test_role_master_login_can_coexist_with_the_single_employee_login(): void
    {
        $role = StaffRole::create([
            'name' => 'Terminal Stylist Role',
            'employee_type' => 'Full-time',
            'permissions' => ['pos' => ['access' => '1']],
            'email' => 'terminal-role@crimpers.test',
            'password' => Hash::make('password123'),
            'branch_id' => $this->branch->id,
        ]);
        User::create([
            'name' => 'Terminal Stylist Role Account',
            'email' => 'terminal-role@crimpers.test',
            'password' => $role->password,
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('staff.store'), [
                'name' => 'Exclusive Stylist',
                'date_of_birth' => '1996-05-12',
                'phone' => '03001234567',
                'emergency_number' => '03007654321',
                'cnic' => '35202-1234567-1',
                'address' => 'Lahore',
                'salary' => 45000,
                'staff_role_id' => $role->id,
                'email' => 'exclusive-stylist@crimpers.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect(route('staff.index'));

        $this->assertSame(
            1,
            Staff::withoutGlobalScopes()->where('staff_role_id', $role->id)->count()
        );
        $this->assertSame(2, User::where('staff_role_id', $role->id)->count());
    }

    public function test_role_is_optional_on_create_and_editable_later_with_password_reset(): void
    {
        $createRes = $this->actingAs($this->admin)->post(route('staff.store'), [
            'name' => 'Bilal Ahmed',
            'date_of_birth' => '1998-03-20',
            'phone' => '03111234567',
            'emergency_number' => '03117654321',
            'cnic' => '35202-9876543-1',
            'address' => 'Model Town, Lahore',
            'salary' => 25000,
        ]);

        $createRes->assertRedirect(route('staff.index'));

        $staff = Staff::withoutGlobalScopes()->first();
        $this->assertNull($staff->staff_role_id);

        $newRole = StaffRole::create([
            'name' => 'Front Desk',
            'employee_type' => 'Contract',
            'permissions' => ['appointments' => ['view' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $updateRes = $this->actingAs($this->admin)->put(route('staff.update', $staff), [
            'name' => 'Bilal Ahmed Updated',
            'date_of_birth' => '1998-03-20',
            'phone' => '03111234567',
            'emergency_number' => '03117654321',
            'cnic' => '35202-9876543-1',
            'address' => 'Model Town, Lahore',
            'salary' => 30000,
            'staff_role_id' => $newRole->id,
            'email' => 'bilal@crimpers.test',
            'password' => 'newpass1234',
            'password_confirmation' => 'newpass1234',
            'status' => '1',
        ]);

        $updateRes->assertRedirect(route('staff.index'));
        $staff->refresh();

        $this->assertSame('Bilal Ahmed Updated', $staff->name);
        $this->assertSame('Contract', $staff->employee_type);
        $this->assertSame($newRole->id, $staff->staff_role_id);
        $this->assertNotNull($staff->user_id);

        $user = User::find($staff->user_id);
        $this->assertSame('bilal@crimpers.test', $user->email);
        $this->assertTrue(Hash::check('newpass1234', $user->password));
        $this->assertTrue($user->hasPermission('appointments', 'view'));
    }

    public function test_automatic_attendance_on_first_login_only_and_no_duplicates_same_day(): void
    {
        $this->branch->update([
            'latitude' => 31.5204,
            'longitude' => 74.3587,
            'allowed_radius_m' => 100,
        ]);

        $role = StaffRole::create([
            'name' => 'Cashier',
            'employee_type' => 'Full-time',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $user = User::create([
            'name' => 'Zainab Ali',
            'email' => 'zainab@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $staff = Staff::create([
            'name' => 'Zainab Ali',
            'email' => 'zainab@crimpers.test',
            'hiring_date' => '2026-01-01',
            'employee_type' => 'Full-time',
            'staff_role_id' => $role->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        $firstLoginTime = Carbon::parse('2026-12-10 09:05:00');
        Carbon::setTestNow($firstLoginTime);

        $this->post('/login', [
            'email' => 'zainab@crimpers.test',
            'password' => 'password123',
            'attendance_latitude' => '31.5204000',
            'attendance_longitude' => '74.3587000',
            'attendance_location_address' => 'Gulberg, Lahore',
            'attendance_location_missing' => '0',
            'attendance_location_status' => 'captured',
        ])->assertRedirect(route('pos.index'));

        $this->assertSame(1, StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->count());
        $att = StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->first();
        $this->assertSame('present', $att->status);
        $this->assertEqualsWithDelta(31.5204, $att->latitude, 0.0001);
        $this->assertEqualsWithDelta(74.3587, $att->longitude, 0.0001);
        $this->assertSame('Gulberg, Lahore', $att->location_address);
        $this->assertFalse($att->location_missing);
        $this->assertSame('at_branch', $att->branch_match_status);
        $this->assertEqualsWithDelta(0, $att->branch_distance_m, 0.1);
        $this->assertSame('09:05:00', $att->check_in_time->format('H:i:s'));

        // Second login later the same day must NOT create duplicate or overwrite check_in_time
        $this->post('/logout');
        Carbon::setTestNow(Carbon::parse('2026-12-10 14:30:00'));

        $this->post('/login', [
            'email' => 'zainab@crimpers.test',
            'password' => 'password123',
            'attendance_latitude' => '31.5500000',
            'attendance_longitude' => '74.3300000',
            'attendance_location_missing' => '0',
            'attendance_location_status' => 'captured',
        ])->assertRedirect(route('pos.index'));

        $this->assertSame(1, StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->count());
        $att->refresh();
        $this->assertSame('09:05:00', $att->check_in_time->format('H:i:s'));

        // Current location & history updated on second login even though attendance wasn't duplicated
        $staff->refresh();
        $this->assertEqualsWithDelta(31.55, $staff->current_latitude, 0.0001);
        $this->assertEqualsWithDelta(74.33, $staff->current_longitude, 0.0001);
        $this->assertSame('14:30:00', $staff->current_location_updated_at->format('H:i:s'));
        $this->assertSame(2, $staff->locationLogs()->count());

        $this->actingAs($this->admin)
            ->get(route('staff.hrms'))
            ->assertOk()
            ->assertDontSee('Branch location not set');

        Carbon::setTestNow();
    }

    public function test_login_with_denied_location_still_marks_attendance_and_flags_missing_location(): void
    {
        $role = StaffRole::create([
            'name' => 'Stylist',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $user = User::create([
            'name' => 'Hamza Tariq',
            'email' => 'hamza@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $staff = Staff::create([
            'name' => 'Hamza Tariq',
            'email' => 'hamza@crimpers.test',
            'hiring_date' => '2026-01-01',
            'employee_type' => 'Employee',
            'staff_role_id' => $role->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->post('/login', [
            'email' => 'hamza@crimpers.test',
            'password' => 'password123',
            'attendance_location_missing' => '1',
            'attendance_location_status' => 'denied',
        ])->assertRedirect(route('pos.index'));

        $att = StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->first();
        $this->assertNotNull($att);
        $this->assertTrue($att->location_missing);
        $this->assertSame('denied', $att->location_status);
        $this->assertNull($att->latitude);
        $this->assertSame('unavailable', $att->branch_match_status);
    }

    public function test_offline_attendance_sync_preserves_original_time_and_prevents_duplicates(): void
    {
        $this->branch->update([
            'latitude' => 31.4812,
            'longitude' => 74.3021,
            'allowed_radius_m' => 100,
        ]);

        $role = StaffRole::create([
            'name' => 'Manager',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $user = User::create([
            'name' => 'Sara Malik',
            'email' => 'sara@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $staff = Staff::create([
            'name' => 'Sara Malik',
            'email' => 'sara@crimpers.test',
            'hiring_date' => '2026-01-01',
            'employee_type' => 'Employee',
            'staff_role_id' => $role->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        $offlineCapturedAt = '2026-12-09 08:45:12';
        Carbon::setTestNow(Carbon::parse('2026-12-09 13:15:00'));

        $res = $this->actingAs($user)->postJson(route('attendance.sync-offline'), [
            'records' => [
                [
                    'email' => 'sara@crimpers.test',
                    'captured_at' => $offlineCapturedAt,
                    'latitude' => 31.4812,
                    'longitude' => 74.3021,
                    'location_missing' => false,
                    'location_status' => 'captured',
                ],
                // Duplicate offline entry for same day should be skipped
                [
                    'email' => 'sara@crimpers.test',
                    'captured_at' => '2026-12-09 10:00:00',
                    'latitude' => 31.4812,
                    'longitude' => 74.3021,
                    'location_missing' => false,
                    'location_status' => 'captured',
                ],
            ],
        ]);

        $res->assertOk()
            ->assertJsonPath('results.0.status', 'recorded')
            ->assertJsonPath('results.1.status', 'duplicate_skipped');

        $this->assertSame(1, StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->count());
        $att = StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->first();
        $this->assertSame('2026-12-09 08:45:12', $att->check_in_time->format('Y-m-d H:i:s'));
        $this->assertSame('offline_sync', $att->login_source);
        $this->assertNotNull($att->synced_at);
        $this->assertSame('present', $att->status);
        $this->assertSame('at_branch', $att->branch_match_status);
        $this->assertEqualsWithDelta(0, $att->branch_distance_m, 0.1);

        Carbon::setTestNow();
    }

    public function test_login_refreshes_existing_daily_attendance_and_location_without_duplicate(): void
    {
        $this->branch->update([
            'latitude' => 31.4812,
            'longitude' => 74.3021,
            'allowed_radius_m' => 100,
        ]);

        $role = StaffRole::create([
            'name' => 'Manager',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $user = User::create([
            'name' => 'Mariam Sheikh',
            'email' => 'mariam@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);

        $staff = Staff::create([
            'name' => 'Mariam Sheikh',
            'email' => 'mariam@crimpers.test',
            'hiring_date' => '2026-01-01',
            'employee_type' => 'Employee',
            'staff_role_id' => $role->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        StaffAttendance::create([
            'staff_id' => $staff->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
            'attendance_date' => '2026-12-10',
            'check_in_time' => '2026-12-10 08:00:00',
            'status' => 'late',
            'location_missing' => true,
        ]);

        $attendanceService = app(AttendanceService::class);
        $firstLogin = $attendanceService->recordLoginAttendance($user, [
            'captured_at' => '2026-12-10T09:00:00+05:00',
            'latitude' => 31.4812,
            'longitude' => 74.3021,
            'location_address' => 'Main Branch',
            'location_status' => 'captured',
        ]);
        $secondLogin = $attendanceService->recordLoginAttendance($user, [
            'captured_at' => '2026-12-10T10:00:00+05:00',
            'latitude' => 31.492,
            'longitude' => 74.3021,
            'location_address' => 'Outside Branch',
            'location_status' => 'captured',
        ]);

        $this->assertSame('duplicate_skipped', $firstLogin['status']);
        $this->assertSame('duplicate_skipped', $secondLogin['status']);
        $this->assertSame(1, StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->count());

        $attendance = StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('present', $attendance->status);
        $this->assertSame('2026-12-10 08:00:00', $attendance->check_in_time->format('Y-m-d H:i:s'));
        $this->assertSame(31.492, $attendance->latitude);
        $this->assertSame('Outside Branch', $attendance->location_address);
        $this->assertSame('outside_branch', $attendance->branch_match_status);
        $this->assertSame(2, $staff->locationLogs()->count());
    }

    public function test_login_outside_assigned_branch_radius_is_marked_outside(): void
    {
        $this->branch->update([
            'latitude' => 31.5204,
            'longitude' => 74.3587,
            'allowed_radius_m' => 100,
        ]);

        $role = StaffRole::create([
            'name' => 'Outside Test Role',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);
        $user = User::create([
            'name' => 'Out of Branch',
            'email' => 'outside@crimpers.test',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);
        $staff = Staff::create([
            'name' => 'Out of Branch',
            'email' => 'outside@crimpers.test',
            'hiring_date' => '2026-01-01',
            'employee_type' => 'Employee',
            'staff_role_id' => $role->id,
            'user_id' => $user->id,
            'branch_id' => $this->branch->id,
        ]);

        $this->post('/login', [
            'email' => 'outside@crimpers.test',
            'password' => 'password123',
            'attendance_latitude' => '31.5500000',
            'attendance_longitude' => '74.3300000',
            'attendance_location_missing' => '0',
            'attendance_location_status' => 'captured',
        ])->assertRedirect(route('pos.index'));

        $attendance = StaffAttendance::withoutGlobalScopes()->where('staff_id', $staff->id)->firstOrFail();
        $this->assertSame('outside_branch', $attendance->branch_match_status);
        $this->assertGreaterThan(100, $attendance->branch_distance_m);
    }

    public function test_student_and_sweeper_roles_are_excluded_from_pos_and_daily_report(): void
    {
        $stylistRole = StaffRole::create(['name' => 'Senior Stylist', 'branch_id' => $this->branch->id]);
        $studentRole = StaffRole::create(['name' => 'Student 1', 'branch_id' => $this->branch->id]);
        $namedStudentRole = StaffRole::create(['name' => 'Ali Student', 'branch_id' => $this->branch->id]);
        $sweeperRole = StaffRole::create(['name' => 'Sweeper', 'branch_id' => $this->branch->id]);

        $stylist = Staff::create([
            'name' => 'Sana Stylist',
            'staff_role_id' => $stylistRole->id,
            'branch_id' => $this->branch->id,
            'status' => true,
            'shift_start' => '00:00:00',
            'shift_end' => '23:59:59',
        ]);
        $student = Staff::create([
            'name' => 'Trainee One',
            'staff_role_id' => $studentRole->id,
            'branch_id' => $this->branch->id,
            'status' => true,
            'shift_start' => '00:00:00',
            'shift_end' => '23:59:59',
        ]);
        $aliStudent = Staff::create([
            'name' => 'Ali Trainee',
            'staff_role_id' => $namedStudentRole->id,
            'branch_id' => $this->branch->id,
            'status' => true,
            'shift_start' => '00:00:00',
            'shift_end' => '23:59:59',
        ]);
        $sweeper = Staff::create([
            'name' => 'Cleaner One',
            'staff_role_id' => $sweeperRole->id,
            'branch_id' => $this->branch->id,
            'status' => true,
            'shift_start' => '00:00:00',
            'shift_end' => '23:59:59',
        ]);

        foreach ([$stylist, $student, $aliStudent, $sweeper] as $s) {
            StaffAttendance::create([
                'staff_id' => $s->id,
                'attendance_date' => now()->toDateString(),
                'status' => 'present',
                'check_in_time' => now(),
                'branch_id' => $this->branch->id,
            ]);
        }

        $this->assertFalse($stylist->isExcludedFromPosAndReports());
        $this->assertTrue($student->isExcludedFromPosAndReports());
        $this->assertTrue($aliStudent->isExcludedFromPosAndReports());
        $this->assertTrue($sweeper->isExcludedFromPosAndReports());

        $this->actingAs($this->admin)
            ->get(route('pos.payment'))
            ->assertOk()
            ->assertSee('Sana Stylist')
            ->assertDontSee('Trainee One')
            ->assertDontSee('Ali Trainee')
            ->assertDontSee('Cleaner One');
    }
}

