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

    public function test_pos_only_user_and_admin_can_use_the_restored_customer_selector_and_customer_routes(): void
    {
        $posUser = $this->createUserWithPermissions('pos-customer@test.com', [
            'pos' => ['access' => '1'],
        ]);
        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin-customer@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'branch_id' => $this->branch->id,
        ]);

        foreach ([$posUser, $admin] as $user) {
            $this->actingAs($user)
                ->get(route('pos.index'))
                ->assertOk()
                ->assertSee('id="lookup-cust-btn"', false)
                ->assertSee('id="pos_customer_name"', false)
                ->assertDontSee('id="pos_customer_select"', false)
                ->assertSee('id="pos_place_id"', false)
                ->assertSee('id="customer-lookup-results"', false)
                ->assertSee("custNameInput.value = c.name || '';", false);

            $created = $this->actingAs($user)->postJson(route('pos.customers.store'), [
                'name' => 'Customer for ' . $user->email,
                'phone' => '0300123456' . $user->id,
                'customer_type' => 'Regular',
            ]);
            $created->assertCreated()->assertJsonPath('success', true);

            $this->actingAs($user)
                ->getJson(route('pos.search-customer', ['customer_id' => $created->json('customer.id')]))
                ->assertOk()
                ->assertJsonPath('customer.id', $created->json('customer.id'));
        }
    }

    public function test_pos_customer_search_normalizes_phone_and_does_not_guess_between_name_matches(): void
    {
        $user = $this->createUserWithPermissions('pos-search@test.com', [
            'pos' => ['access' => '1'],
        ]);
        $phoneMatch = Customer::create([
            'name' => 'Aisha Khan',
            'phone' => '0300 123-4567',
        ]);
        Customer::create([
            'name' => 'Aisha Khan',
            'phone' => '0300 765-4321',
        ]);

        $this->actingAs($user)
            ->getJson(route('pos.search-customer', ['phone' => '+92 300 123 4567']))
            ->assertOk()
            ->assertJsonPath('customer.id', $phoneMatch->id);

        $this->actingAs($user)
            ->getJson(route('pos.search-customer', ['name' => 'Aisha Khan']))
            ->assertOk()
            ->assertJsonCount(2, 'customers')
            ->assertJsonPath('customer', null);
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

