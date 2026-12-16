<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationIdentifierTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
        ]);
    }

    private function createLoginUser(
        string $email,
        ?string $mobileNumber,
        string $password,
        bool $mustChangePassword = false,
        array $permissions = ['pos' => ['access' => '1']]
    ): User {
        $role = StaffRole::create([
            'name' => 'Role ' . $email,
            'permissions' => $permissions,
            'branch_id' => $this->branch->id,
        ]);

        return User::create([
            'name' => 'Test User',
            'email' => $email,
            'mobile_number' => $mobileNumber,
            'password' => Hash::make($password),
            'must_change_password' => $mustChangePassword,
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Administrator',
            'email' => 'admin@example.com',
            'password' => Hash::make('admin-password'),
            'role' => 'admin',
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_user_can_log_in_with_email_or_mobile_number(): void
    {
        $this->createLoginUser('staff@example.com', '03001234567', 'valid-password');

        $this->post('/login', [
            'identifier' => 'STAFF@example.com',
            'password' => 'valid-password',
        ])->assertRedirect(route('pos.index'));

        auth()->logout();
        $this->post('/login', [
            'identifier' => '03001234567',
            'password' => 'valid-password',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_invalid_credentials_use_a_generic_message_and_are_rate_limited(): void
    {
        RateLimiter::clear('login:' . hash('sha256', 'staff@example.com|127.0.0.1'));
        $this->createLoginUser('staff@example.com', '03001234567', 'valid-password');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'identifier' => 'staff@example.com',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors(['identifier' => 'Invalid login or password']);
        }

        $this->post('/login', [
            'identifier' => 'staff@example.com',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_admin_role_login_creation_rejects_duplicate_identifiers_and_invalid_numeric_identifiers(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $this->post(route('staff-roles.store'), [
            'name' => 'First Role',
            'email' => 'first@example.com',
            'mobile_number' => '03001234567',
            'login_password' => 'AdminSetPassword123',
            'login_password_confirmation' => 'AdminSetPassword123',
            'permissions' => ['pos' => ['access' => '1']],
        ])->assertRedirect(route('staff-roles.index'));

        $role = StaffRole::where('email', 'first@example.com')->firstOrFail();
        $account = $role->users()->firstOrFail();
        $this->assertFalse($account->must_change_password);
        $this->assertTrue(Hash::check('AdminSetPassword123', $account->password));

        $this->post(route('staff-roles.store'), [
            'name' => 'Duplicate Email Role',
            'email' => 'FIRST@example.com',
            'mobile_number' => '03007654321',
        ])->assertSessionHasErrors('email');

        $this->post(route('staff-roles.store'), [
            'name' => 'Duplicate Mobile Role',
            'email' => 'second@example.com',
            'mobile_number' => '03001234567',
        ])->assertSessionHasErrors('mobile_number');

        $this->post(route('staff-roles.store'), [
            'name' => 'Invalid Mobile Role',
            'email' => 'third@example.com',
            'mobile_number' => '030012345678',
        ])->assertSessionHasErrors('mobile_number');

        $this->post(route('staff-roles.reset-login-password', $role->id), [
            'password' => 'AdminResetPassword123',
            'password_confirmation' => 'AdminResetPassword123',
        ])
            ->assertRedirect();
        $this->assertFalse($account->fresh()->must_change_password);
        $this->assertTrue(Hash::check('AdminResetPassword123', $account->fresh()->password));
    }

    public function test_numeric_login_identifiers_must_be_digits_and_at_most_eleven_digits(): void
    {
        $this->post('/login', [
            'identifier' => '030012345678',
            'password' => 'any-password',
        ])->assertSessionHasErrors('identifier');

        $this->post('/login', [
            'identifier' => '42A3',
            'password' => 'any-password',
        ])->assertSessionHasErrors('identifier');
    }

    public function test_short_numeric_role_identifier_can_be_used_to_log_in(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin);

        $this->post(route('staff-roles.store'), [
            'name' => 'Short Number Role',
            'mobile_number' => '4223',
            'login_password' => 'AdminSetPassword123',
            'login_password_confirmation' => 'AdminSetPassword123',
            'permissions' => ['pos' => ['access' => '1']],
        ])->assertRedirect(route('staff-roles.index'));

        $this->post(route('staff-roles.store'), [
            'name' => 'Ten Digit Number Role',
            'mobile_number' => '0304546527',
            'login_password' => 'AdminSetPassword123',
            'login_password_confirmation' => 'AdminSetPassword123',
            'permissions' => ['pos' => ['access' => '1']],
        ])->assertRedirect(route('staff-roles.index'));

        $this->post('/login', [
            'identifier' => '4223',
            'password' => 'AdminSetPassword123',
        ])->assertRedirect(route('pos.index'));

        auth()->logout();
        $this->post('/login', [
            'identifier' => '0304546527',
            'password' => 'AdminSetPassword123',
        ])->assertRedirect(route('pos.index'));
    }

    public function test_employee_cannot_change_an_admin_assigned_password(): void
    {
        $user = $this->createLoginUser('new-user@example.com', '03001234567', '03001234567', true);

        $this->post('/login', [
            'identifier' => '03001234567',
            'password' => '03001234567',
        ])->assertRedirect(route('password.change'));

        $this->get(route('pos.index'))->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk()
            ->assertSee('An administrator must set or reset your password.');
        $this->post(route('password.change.update'), [
            'password' => 'employee-chooses-own-password',
            'password_confirmation' => 'employee-chooses-own-password',
        ])->assertForbidden();
        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_role_permissions_are_still_enforced_after_login(): void
    {
        $this->createLoginUser('pos-only@example.com', '03009876543', 'valid-password');

        $this->post('/login', [
            'identifier' => 'pos-only@example.com',
            'password' => 'valid-password',
        ])->assertRedirect(route('pos.index'));

        $this->get(route('pos.index'))->assertOk();
        $this->get(route('pos.payment'))->assertForbidden();
    }

    public function test_unassigned_module_routes_are_blocked(): void
    {
        $user = $this->createLoginUser(
            'restricted@example.com',
            '03001112222',
            'valid-password',
            false,
            ['customers' => ['view' => '1']]
        );
        $this->actingAs($user);

        $this->get(route('appointments.index'))->assertForbidden();
        $this->get(route('appointments.create'))->assertForbidden();
        $this->get(route('staff.my-service-history'))->assertForbidden();
        $this->get(route('admin.chart-data'))->assertForbidden();
        $this->get(route('admin.branch.select'))->assertForbidden();
        $this->post(route('branch.switch'), ['branch_id' => $this->branch->id])->assertForbidden();
    }
}
