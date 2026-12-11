<?php

namespace Tests\Unit;

use App\Models\Customer;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CustomerMembershipStatusTest extends TestCase
{
    public function test_membership_expiry_string_is_cast_to_a_date_before_status_check(): void
    {
        $customer = new Customer();
        $customer->membership_type = 'Gold';
        $customer->membership_expires = '2099-12-31';

        $this->assertInstanceOf(Carbon::class, $customer->membership_expires);
        $this->assertSame('Active', $customer->membership_status);
    }
}
