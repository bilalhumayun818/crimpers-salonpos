<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosPaymentReviewAccessTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $this->branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MAIN',
        ]);
    }

    protected function createUserWithPermissions(string $email, array $permissions): User
    {
        $role = StaffRole::create([
            'name' => 'Role ' . $email,
            'permissions' => $permissions,
            'branch_id' => $this->branch->id,
        ]);

        return User::create([
            'name' => 'User ' . $email,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $role->id,
            'branch_id' => $this->branch->id,
        ]);
    }

    public function test_pos_only_user_cannot_access_payment_or_pos_review(): void
    {
        $user = $this->createUserWithPermissions('pos@test.com', [
            'pos' => ['access' => '1'],
        ]);

        $this->actingAs($user)->get(route('pos.index'))->assertOk();
        $this->actingAs($user)->get(route('pos.payment'))->assertStatus(403);
        $this->actingAs($user)->postJson(route('pos.store'), [])->assertStatus(403);
        $this->actingAs($user)->get(route('pos-review.index'))->assertStatus(403);
    }

    public function test_payment_only_user_cannot_access_pos_or_pos_review(): void
    {
        $user = $this->createUserWithPermissions('payment@test.com', [
            'payment' => ['access' => '1'],
        ]);

        $this->actingAs($user)->get(route('pos.payment'))->assertOk();
        $this->actingAs($user)->get(route('pos.index'))->assertStatus(403);
        $this->actingAs($user)->get(route('pos-review.index'))->assertStatus(403);
    }

    public function test_pos_review_only_user_excludes_sweeper_and_student_customers(): void
    {
        $user = $this->createUserWithPermissions('review@test.com', [
            'pos_review' => ['access' => '1'],
        ]);

        $regular = Customer::create([
            'name' => 'Fatima Regular',
            'customer_type' => 'Regular',
            'phone' => '03001112233',
            'branch_id' => $this->branch->id,
        ]);
        $student = Customer::create([
            'name' => 'Ali Student',
            'customer_type' => 'Student',
            'phone' => '03004445566',
            'branch_id' => $this->branch->id,
        ]);
        $sweeper = Customer::create([
            'name' => 'Kamran',
            'customer_type' => 'Sweeper',
            'phone' => '03007778899',
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($user)->get(route('pos.index'))->assertStatus(403);
        $this->actingAs($user)->get(route('pos.payment'))->assertStatus(403);

        $this->actingAs($user)
            ->get(route('pos-review.index'))
            ->assertOk()
            ->assertSee('Fatima Regular')
            ->assertDontSee('Ali Student')
            ->assertDontSee('Kamran');

        $this->actingAs($user)
            ->getJson(route('pos-review.search', ['code' => (string) $regular->id]))
            ->assertOk()
            ->assertJsonCount(1, 'customers')
            ->assertJsonPath('customers.0.id', $regular->id);

        $this->actingAs($user)
            ->getJson(route('pos-review.search', ['code' => (string) $student->id]))
            ->assertOk()
            ->assertJsonCount(0, 'customers');

        $this->actingAs($user)
            ->getJson(route('pos-review.search', ['code' => (string) $sweeper->id]))
            ->assertOk()
            ->assertJsonCount(0, 'customers');

        // Direct URL to regular customer opens payment page; Sweeper/Student is blocked
        $this->actingAs($user)->get(route('pos-review.payment', $regular->id))->assertOk();
        $this->actingAs($user)->get(route('pos-review.payment', $student->id))->assertStatus(403);
        $this->actingAs($user)->get(route('pos-review.payment', $sweeper->id))->assertStatus(403);
    }

    public function test_user_with_all_three_modules_can_access_all_screens(): void
    {
        $user = $this->createUserWithPermissions('all@test.com', [
            'pos' => ['access' => '1'],
            'payment' => ['access' => '1'],
            'pos_review' => ['access' => '1'],
        ]);

        $this->actingAs($user)->get(route('pos.index'))->assertOk();
        $this->actingAs($user)->get(route('pos.payment'))->assertOk();
        $this->actingAs($user)->get(route('pos-review.index'))->assertOk();
    }
}

