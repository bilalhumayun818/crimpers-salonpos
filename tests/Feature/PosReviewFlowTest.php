<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Place;
use App\Models\PosOrder;
use App\Models\Service;
use App\Models\Staff;
use App\Models\StaffRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosReviewFlowTest extends TestCase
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

    public function test_full_pos_to_pos_review_to_payment_flow_and_double_pay_prevention(): void
    {
        $posRole = StaffRole::create([
            'name' => 'POS Employee',
            'permissions' => ['pos' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $managerRole = StaffRole::create([
            'name' => 'POS Review Manager',
            'permissions' => ['pos_review' => ['access' => '1']],
            'branch_id' => $this->branch->id,
        ]);

        $employeeUser = User::create([
            'name' => 'Nadia Stylist',
            'email' => 'nadia@test.com',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $posRole->id,
            'branch_id' => $this->branch->id,
        ]);

        $employeeStaff = Staff::create([
            'name' => 'Nadia Stylist',
            'email' => 'nadia@test.com',
            'staff_role_id' => $posRole->id,
            'user_id' => $employeeUser->id,
            'branch_id' => $this->branch->id,
            'status' => true,
        ]);

        $managerUser = User::create([
            'name' => 'Manager',
            'email' => 'manager@test.com',
            'password' => Hash::make('password123'),
            'role' => 'staff',
            'staff_role_id' => $managerRole->id,
            'branch_id' => $this->branch->id,
        ]);

        $place = Place::where('name', 'Facial Room')->firstOrFail();
        $service = Service::create([
            'name' => 'Gold Facial',
            'price' => 3500,
            'duration' => 60,
            'branch_id' => $this->branch->id,
        ]);

        // 1. Employee creates customer inline from POS
        $custRes = $this->actingAs($employeeUser)->postJson(route('pos.customers.store'), [
            'name' => 'Hina Tariq',
            'phone' => '03009998877',
            'customer_type' => 'Regular',
        ]);
        $custRes->assertStatus(201);
        $customerId = $custRes->json('customer.id');

        // 2. Employee records POS entry (Pending Payment) and cannot take payment directly
        $orderRes = $this->actingAs($employeeUser)->postJson(route('pos.orders.store'), [
            'customer_id' => $customerId,
            'place_id' => $place->id,
            'items' => [[
                'id' => $service->id,
                'type' => 'service',
                'name' => 'Gold Facial',
                'price' => 3500,
                'qty' => 1,
                'sub' => 3500,
            ]],
            'subtotal' => 3500,
            'discount' => 0,
            'total_amount' => 3500,
        ]);
        $orderRes->assertStatus(201)->assertJsonPath('order.status', 'pending_payment');
        $orderId = $orderRes->json('order.id');
        $legacyOrder = PosOrder::withoutGlobalScopes()->findOrFail($orderId);
        $legacyOrder->update([
            'items' => [[
                'id' => $service->id,
                'type' => 'service',
                'name' => 'Gold Facial',
                'price' => 3500,
                'quantity' => 1,
                'subtotal' => 3500,
            ]],
        ]);

        $this->actingAs($employeeUser)->get(route('pos.payment'))->assertStatus(403);
        $this->actingAs($employeeUser)->get(route('pos-review.index'))->assertStatus(403);

        // 3. Manager sees pending card on POS Review & feed
        $this->actingAs($managerUser)
            ->get(route('pos-review.index'))
            ->assertOk()
            ->assertSee('Hina Tariq')
            ->assertSee('Facial Room')
            ->assertSee('Nadia Stylist')
            ->assertSee('Gold Facial');

        $this->actingAs($managerUser)
            ->getJson(route('pos-review.feed', ['place_id' => $place->id]))
            ->assertOk()
            ->assertJsonCount(1, 'orders')
            ->assertJsonPath('orders.0.items.0.name', 'Gold Facial');

        // 4. Manager opens Payment page for that entry and completes payment
        $this->actingAs($managerUser)
            ->get(route('pos-review.order.payment', $orderId))
            ->assertOk()
            ->assertSee('Gold Facial');

        $checkoutRes = $this->actingAs($managerUser)->postJson(route('pos.store'), [
            'pos_order_id' => $orderId,
            'customer_id' => $customerId,
            'customer_name' => 'Hina Tariq',
            'payment_method' => 'cash',
            'total_amount' => 3500,
            'payable_amount' => 3500,
            'cash_received' => 3500,
            'items' => [[
                'id' => $service->id,
                'type' => 'service',
                'name' => 'Gold Facial',
                'quantity' => 1,
                'price' => 3500,
                'subtotal' => 3500,
            ]],
        ]);
        $checkoutRes->assertOk()->assertJsonPath('success', true);

        $order = PosOrder::withoutGlobalScopes()->findOrFail($orderId);
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->invoice_id);

        $invoice = Invoice::withoutGlobalScopes()->findOrFail($order->invoice_id);
        $this->assertSame($customerId, $invoice->customer_id);
        $this->assertSame('Facial Room', $invoice->place_name);
        $this->assertSame($employeeStaff->id, $invoice->staff_id);
        $this->assertSame('Nadia Stylist', $invoice->staff_names);
        $this->assertDatabaseHas('invoice_items', [
            'invoice_id' => $invoice->id,
            'itemizable_id' => $service->id,
            'custom_name' => 'Gold Facial',
        ]);
        $this->assertTrue(Customer::findOrFail($customerId)->invoices()->whereKey($invoice->id)->exists());
        $this->actingAs($employeeUser)
            ->getJson(route('pos.search-customer', ['customer_id' => $customerId]))
            ->assertOk()
            ->assertJsonPath('customer.recent_items.0', 'Gold Facial');

        // 5. Pending feed no longer shows paid order; Paid history shows it
        $this->actingAs($managerUser)
            ->getJson(route('pos-review.feed', ['status' => 'pending_payment']))
            ->assertOk()
            ->assertJsonCount(0, 'orders');

        $this->actingAs($managerUser)
            ->getJson(route('pos-review.feed', ['status' => 'paid']))
            ->assertOk()
            ->assertJsonCount(1, 'orders');

        // 6. Double payment is prevented
        $this->actingAs($managerUser)->postJson(route('pos.store'), [
            'pos_order_id' => $orderId,
            'customer_id' => $customerId,
            'payment_method' => 'cash',
            'total_amount' => 3500,
            'payable_amount' => 3500,
            'items' => [[
                'id' => $service->id,
                'type' => 'service',
                'name' => 'Gold Facial',
                'quantity' => 1,
                'price' => 3500,
                'subtotal' => 3500,
            ]],
        ])->assertStatus(409);
    }

    public function test_admin_can_add_edit_and_disable_places_in_business_settings(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-places@test.com',
            'password' => Hash::make('password123'),
            'role' => 'admin',
            'branch_id' => $this->branch->id,
        ]);

        $this->actingAs($admin)
            ->post(route('business-settings.places.store'), ['name' => 'VIP Suite'])
            ->assertRedirect();

        $place = Place::where('name', 'VIP Suite')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('business-settings.places.update', $place), ['name' => 'VIP Suite 2'])
            ->assertRedirect();

        $this->assertSame('VIP Suite 2', $place->fresh()->name);

        $this->actingAs($admin)
            ->patch(route('business-settings.places.toggle', $place))
            ->assertRedirect();

        $this->assertFalse($place->fresh()->is_active);
    }
}

