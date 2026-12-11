<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Service;
use App\Models\Product;
use App\Models\ServicePackage;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\ProductUsage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Staff;
use App\Models\InvoiceStaffCommission;
use App\Models\Branch;

class POSController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        $services = Service::all();
        $products = Product::where('current_stock', '>', 0)->get();
        $packages = ServicePackage::where('is_active', true)->get();
        $popularServices = Service::where('is_popular', true)->get();

        return view('pos.index', compact('categories', 'services', 'products', 'packages', 'popularServices'));
    }

    public function payment(?Customer $reviewCustomer = null, bool $isPosReview = false)
    {
        $staff = Staff::with('role')->available()->get()->filter(function ($s) {
            return $s->is_on_shift && !$s->isExcludedFromPosAndReports();
        })->values();
        $branchId = session('current_branch_id', auth()->user()->branch_id ?? 1);
        $currentBranch = Branch::find($branchId);
        $supportsExtraAmount = $currentBranch && str_starts_with(strtolower(trim((string) $currentBranch->name)), 'green avenue');
        $supportsPearlCityFee = $currentBranch && str_starts_with(strtolower(trim((string) $currentBranch->name)), 'pearl city');
        // $pearlCityFeeAmount = $supportsPearlCityFee ? random_int(250, 400) : 0;
        $pearlCityFeeAmount = 0;
        if ($supportsPearlCityFee) {
            $roll = random_int(1, 100);
            if ($roll >= 40) {            // lower than 40 = no fee
                $pearlCityFeeAmount = random_int(250, 400);
            }
        }

        $reviewCustomerPayload = $reviewCustomer ? [
            'id' => $reviewCustomer->id,
            'name' => $reviewCustomer->name,
            'phone' => $reviewCustomer->phone,
            'pending_balance' => (float) ($reviewCustomer->pending_balance ?? 0),
        ] : null;

        return view('pos.payment', compact(
            'staff',
            'supportsExtraAmount',
            'supportsPearlCityFee',
            'pearlCityFeeAmount',
            'reviewCustomerPayload',
            'isPosReview'
        ));
    }

    public function posReview()
    {
        $recentCustomers = Customer::latest()
            ->take(40)
            ->get()
            ->reject(fn (Customer $c) => $c->isSweeperOrStudent())
            ->take(15)
            ->values();

        return view('pos.review', compact('recentCustomers'));
    }

    public function searchPosReviewCustomer(Request $request)
    {
        $code = trim((string) $request->input('code', $request->input('q', '')));
        if ($code === '') {
            return response()->json(['success' => true, 'customers' => []]);
        }

        $numericCode = preg_replace('/[^0-9]/', '', $code);
        $lowerQuery = strtolower($code);

        $matches = Customer::all()
            ->reject(fn (Customer $c) => $c->isSweeperOrStudent())
            ->filter(function (Customer $cust) use ($numericCode, $lowerQuery) {
                if ($numericCode !== '' && (string) $cust->id === $numericCode) {
                    return true;
                }
                $custName = strtolower((string) ($cust->name ?? ''));
                $custPhone = preg_replace('/[^0-9]/', '', (string) ($cust->phone ?? ''));

                return ($lowerQuery !== '' && str_contains($custName, $lowerQuery))
                    || ($numericCode !== '' && $custPhone !== '' && str_contains($custPhone, $numericCode));
            })
            ->take(20)
            ->map(function (Customer $cust) {
                return [
                    'id' => $cust->id,
                    'code' => '#' . $cust->id,
                    'name' => $cust->name,
                    'phone' => $cust->phone,
                    'pending_balance' => (float) ($cust->pending_balance ?? 0),
                    'payment_url' => route('pos-review.payment', $cust->id),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'customers' => $matches,
        ]);
    }

    public function posReviewPayment(Customer $customer)
    {
        if ($customer->isSweeperOrStudent()) {
            abort(403, 'Customers of type Sweeper or Student cannot be opened in POS Review.');
        }

        return $this->payment($customer, true);
    }

    public function store(Request $request)
    {
        $request->validate([
            'items'                    => 'nullable|array',
            'payment_method'           => 'required|string',
            'total_amount'             => 'required|numeric',
            'payable_amount'           => 'required|numeric',
            'customer_id'              => 'nullable|exists:customers,id',
            'discount'                 => 'nullable|numeric',
            'previous_balance'         => 'nullable|numeric|min:0',
            'staff_allocations'        => 'nullable|array',
            'staff_allocations.*.id'   => 'required|exists:staff,id',
            'staff_allocations.*.amount' => 'required|numeric|min:0',
            'is_credit_bill'           => 'nullable|boolean',
            'bank_name'                => 'nullable|string',
            'split_bank'               => 'nullable|numeric',
            'split_card'               => 'nullable|numeric|min:0',
            'extra_amount'             => 'nullable|numeric|min:0',
            'extra_cash_amount'        => 'nullable|numeric|min:0',
            'extra_card_amount'        => 'nullable|numeric|min:0',
            'extra_bank_amount'        => 'nullable|numeric|min:0',
            'pearl_city_fee_amount'    => 'nullable|numeric|min:0|max:400',
        ]);

        if (!auth()->user()->hasPermission('payment', 'access')) {
            if (!$request->customer_id) {
                return response()->json(['success' => false, 'message' => 'Customer is required when checking out via POS Review.'], 403);
            }
            $reviewCustomer = Customer::find($request->customer_id);
            if (!$reviewCustomer || $reviewCustomer->isSweeperOrStudent()) {
                return response()->json(['success' => false, 'message' => 'This customer cannot be processed via POS Review.'], 403);
            }
        }

        if ($request->is_credit_bill) {
            if (!$request->customer_id && (!$request->customer_name || $request->customer_name === 'Walk-in Customer')) {
                return response()->json(['success' => false, 'message' => 'Customer information is required for credit bills.'], 400);
            }
        }

        return DB::transaction(function () use ($request) {
            $branchId = session('current_branch_id', auth()->user()->branch_id ?? 1);
            $currentBranch = Branch::find($branchId);
            $supportsExtraAmount = $currentBranch && str_starts_with(strtolower(trim((string) $currentBranch->name)), 'green avenue');
            $supportsPearlCityFee = $currentBranch && str_starts_with(strtolower(trim((string) $currentBranch->name)), 'pearl city');
            $pearlCityFeeAmount = $supportsPearlCityFee && $request->payment_method === 'cash'
                ? (float) $request->input('pearl_city_fee_amount', 0)
                : 0;
            // if ($supportsPearlCityFee && $request->payment_method === 'cash' && ($pearlCityFeeAmount < 250 || $pearlCityFeeAmount > 400)) {
            if ($supportsPearlCityFee && $request->payment_method === 'cash'
                && $pearlCityFeeAmount != 0
                && ($pearlCityFeeAmount < 250 || $pearlCityFeeAmount > 400)) {
                return response()->json(['success' => false, 'message' => 'The Pearl City service fee must be between PKR 250 and PKR 400. Refresh checkout and try again.'], 422);
            }
            if (!$supportsPearlCityFee) {
                $pearlCityFeeAmount = 0;
            }
            $payableAmount = (float) $request->payable_amount + $pearlCityFeeAmount;
            $extraAmount = $supportsExtraAmount ? (float) $request->input('extra_amount', 0) : 0;
            $extraCashAmount = $supportsExtraAmount ? (float) $request->input('extra_cash_amount', 0) : 0;
            $extraCardAmount = $supportsExtraAmount ? (float) $request->input('extra_card_amount', 0) : 0;
            $extraBankAmount = $supportsExtraAmount ? (float) $request->input('extra_bank_amount', 0) : 0;
            if (!$request->boolean('is_credit_bill') && $supportsExtraAmount) {
                if ($request->payment_method === 'cash') {
                    $extraCashAmount = $extraAmount;
                    $extraCardAmount = $extraBankAmount = 0;
                } elseif ($request->payment_method === 'card') {
                    $extraCardAmount = $extraAmount;
                    $extraCashAmount = $extraBankAmount = 0;
                } elseif ($request->payment_method === 'bank') {
                    $extraBankAmount = $extraAmount;
                    $extraCashAmount = $extraCardAmount = 0;
                } elseif ($request->payment_method !== 'split') {
                    $extraAmount = $extraCashAmount = $extraCardAmount = $extraBankAmount = 0;
                }
            }
            if ($request->boolean('is_credit_bill')) {
                $extraAmount = $extraCashAmount = $extraCardAmount = $extraBankAmount = 0;
            }
            if ($supportsExtraAmount && $request->payment_method === 'split'
                && abs(($extraCashAmount + $extraCardAmount + $extraBankAmount) - $extraAmount) > 0.01) {
                return response()->json(['success' => false, 'message' => 'Extra cash, card, and bank amounts must equal the extra amount.'], 422);
            }
            $changeReturned = 0;
            if (!$request->boolean('is_credit_bill')) {
                if ($request->payment_method === 'cash') {
                    $changeReturned = max(0, (float) $request->input('cash_received', 0) - $payableAmount - $extraAmount);
                } elseif (in_array($request->payment_method, ['card', 'bank'], true)) {
                    $changeReturned = max(0, (float) $request->input('cash_received', 0) - $payableAmount - $extraAmount);
                } elseif ($request->payment_method === 'split') {
                    $splitTendered = (float) $request->input('split_cash', 0)
                        + (float) $request->input('split_card', 0)
                        + (float) $request->input('split_bank', 0);
                    $changeReturned = max(0, $splitTendered - $payableAmount);
                }
            }
            $customerId = $request->customer_id;

            // Auto-lookup/create customer based on phone (Unique identifier)
            if (!$customerId && $request->customer_phone) {
                // ⚠️ phone is ENCRYPTED — cannot use SQL WHERE/LIKE.
                // Load all customers and compare after decryption.
                $inputPhoneClean = preg_replace('/[^0-9]/', '', $request->customer_phone);

                $customer = Customer::all()->first(function ($cust) use ($inputPhoneClean) {
                    $custPhoneClean = preg_replace('/[^0-9]/', '', (string) ($cust->phone ?? ''));
                    return $custPhoneClean && str_contains($custPhoneClean, $inputPhoneClean);
                });

                if ($customer) {
                    $customerId = $customer->id;
                    // Sync name if it's not a generic walk-in
                    if ($request->customer_name && $request->customer_name !== 'Walk-in Customer') {
                        $customer->update(['name' => $request->customer_name]);
                    }
                } elseif ($request->customer_name && $request->customer_name !== 'Walk-in Customer') {
                    // No customer found with this phone → CREATE NEW
                    $newCustomer = Customer::create([
                        'name' => $request->customer_name,
                        'phone' => $request->customer_phone,
                        'membership_type' => 'Standard'
                    ]);
                    $customerId = $newCustomer->id;
                }
            }

            $status = 'paid';
            $pendingAmount = 0;
            if (!auth()->user()->hasPermission('payment', 'access')) {
            if (!$request->customer_id) {
                return response()->json(['success' => false, 'message' => 'Customer is required when checking out via POS Review.'], 403);
            }
            $reviewCustomer = Customer::find($request->customer_id);
            if (!$reviewCustomer || $reviewCustomer->isSweeperOrStudent()) {
                return response()->json(['success' => false, 'message' => 'This customer cannot be processed via POS Review.'], 403);
            }
        }

        if ($request->is_credit_bill) {
                $status = 'pending';
                $pendingAmount = max(0, $payableAmount - floatval($request->cash_received ?? 0));
            }

            $staffNames = [];
            if (!empty($request->staff_allocations)) {
                $staffIds = array_column($request->staff_allocations, 'id');
                $staffList = \App\Models\Staff::whereIn('id', $staffIds)->pluck('name')->toArray();
                $staffNames = implode(', ', $staffList);
            }

            $invoice = Invoice::create([
                'invoice_no' => 'INV-' . strtoupper(Str::random(8)),
                'user_id' => Auth::id() ?? 1, // Fallback for dev
                'customer_id' => $customerId,
                'customer_name' => $request->customer_name ?? 'Walk-in Customer',
                'total_amount' => $request->total_amount,
                'tax' => $request->tax ?? 0,
                'discount' => $request->discount ?? 0,
                'payable_amount' => $payableAmount,
                'payment_method' => $request->payment_method,
                'cash_received' => $request->cash_received,
                'change_returned' => $changeReturned,
                'bank_name' => $request->bank_name,
                'pending_amount' => $pendingAmount,
                'split_bank' => $request->split_bank ?? 0,
                'split_cash' => $request->split_cash ?? 0,
                'split_card' => $request->split_card ?? 0,
                'extra_amount' => $extraAmount,
                'extra_cash_amount' => $extraCashAmount,
                'extra_card_amount' => $extraCardAmount,
                'extra_bank_amount' => $extraBankAmount,
                'pearl_city_fee_amount' => $pearlCityFeeAmount,
                'status' => $status,
                'staff_id' => !empty($request->staff_allocations) ? $request->staff_allocations[0]['id'] : null,
                'staff_names' => empty($staffNames) ? null : $staffNames,
            ]);

            foreach ($request->items as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'itemizable_id' => $item['id'],
                    'itemizable_type' => $item['type'] === 'service' ? Service::class : ($item['type'] === 'package' ? ServicePackage::class : Product::class),
                    'custom_name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                ]);

                if ($item['type'] === 'product') {
                    $product = Product::find($item['id']);
                    $product->decrement('current_stock', $item['quantity']);

                    // Track product usage
                    ProductUsage::create([
                        'product_id' => $item['id'],
                        'invoice_id' => $invoice->id,
                        'quantity_used' => $item['quantity'],
                        'usage_date' => now(),
                        'notes' => 'Sold via POS'
                    ]);
                } elseif ($item['type'] === 'service') {
                    // Auto-deduct service supplies if configured
                    $this->deductServiceSupplies($item['id'], $item['quantity'], $invoice->id);
                } elseif ($item['type'] === 'package') {
                    // Handle package services and their supplies
                    $package = ServicePackage::with('services')->find($item['id']);
                    if ($package) {
                        foreach ($package->services as $service) {
                            $this->deductServiceSupplies($service->id, $item['quantity'], $invoice->id);
                        }
                    }
                }
            }

            // Process Multi-Staff Allocations for Commission and Ratings
            if (!empty($request->staff_allocations)) {
                foreach ($request->staff_allocations as $allocation) {
                    $performer = Staff::find($allocation['id']);
                    if ($performer) {
                        // 1. Update Rating
                        if ($request->rating) {
                            $performer->increment('rating_total', (int) $request->rating);
                            $performer->increment('rating_count');
                        }

                        // 2. Add Commission based on their allocated manual amount
                        // NOTE: The frontend already applies the discount to this allocated amount pool
                        $allocatedAmt   = floatval($allocation['amount']);
                        $commissionRate = floatval($performer->commission_per_service);
                        $commissionAmt  = $allocatedAmt > 0 ? $allocatedAmt * ($commissionRate / 100) : 0;

                        if ($allocatedAmt > 0) {
                            $performer->increment('total_earned_commission', $commissionAmt);
                        }

                        // 3. Save a permanent commission record for this invoice
                        InvoiceStaffCommission::create([
                            'invoice_id'       => $invoice->id,
                            'staff_id'         => $performer->id,
                            'staff_name'       => $performer->name,
                            'allocated_amount' => $allocatedAmt,
                            'commission_rate'  => $commissionRate,
                            'commission_earned'=> $commissionAmt,
                        ]);
                    }
                }
            }

            // Update customer's persistent pending_balance
            if ($customerId) {
                $customerRecord = Customer::find($customerId);
                if ($customerRecord) {
                    $previousBalance = floatval($request->previous_balance ?? 0);
                    $totalPaidNow    = floatval($request->cash_received ?? 0);

                    // For split payments, sum all components
                    if ($request->payment_method === 'split') {
                        $totalPaidNow = floatval($request->split_cash ?? 0)
                                      + floatval($request->split_card ?? 0)
                                      + floatval($request->split_bank ?? 0);
                    }

                    // Grand bill = services total + previous balance
                    $grandTotal     = floatval($request->total_amount) - floatval($request->discount ?? 0) + $previousBalance + $pearlCityFeeAmount;

                    if (!auth()->user()->hasPermission('payment', 'access')) {
            if (!$request->customer_id) {
                return response()->json(['success' => false, 'message' => 'Customer is required when checking out via POS Review.'], 403);
            }
            $reviewCustomer = Customer::find($request->customer_id);
            if (!$reviewCustomer || $reviewCustomer->isSweeperOrStudent()) {
                return response()->json(['success' => false, 'message' => 'This customer cannot be processed via POS Review.'], 403);
            }
        }

        if ($request->is_credit_bill) {
                        // Credit bill: partial payment allowed
                        $newBalance = max(0, $grandTotal - $totalPaidNow);
                    } else {
                        // Full payment: any remaining previous balance is cleared
                        // (they paid the full payable_amount which includes previous balance)
                        $newBalance = 0;
                    }

                    $customerRecord->update(['pending_balance' => $newBalance]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Invoice generated successfully',
                'invoice' => $invoice->load('items.itemizable'),
            ]);
        });
    }

    private function deductServiceSupplies($serviceId, $quantity, $invoiceId)
    {
        // Get service supplies that need to be auto-deducted
        $serviceSupplies = \App\Models\ServiceSupply::where('service_id', $serviceId)
            ->where('is_active', true)
            ->with('product')
            ->get();

        foreach ($serviceSupplies as $supply) {
            $product = $supply->product;
            $totalQuantity = $supply->quantity_per_service * $quantity;

            // Check if product tracks inventory and has sufficient stock
            if ($product && $product->track_inventory && $product->current_stock >= $totalQuantity) {
                // Deduct from inventory
                $product->decrement('current_stock', $totalQuantity);

                // Track product usage
                ProductUsage::create([
                    'product_id' => $product->id,
                    'service_id' => $serviceId,
                    'invoice_id' => $invoiceId,
                    'quantity_used' => $totalQuantity,
                    'usage_date' => now(),
                    'notes' => 'Auto-deducted for service performance'
                ]);
            } else {
                // Log insufficient stock or skip deduction
                // You might want to add logging here or notify staff
                Log::warning("Insufficient stock for auto-deduction: Product {$product->name} needs {$totalQuantity} units, has {$product->current_stock}");
            }
        }
    }

    public function checkCoupon(Request $request)
    {
        $code = $request->input('code');
        $totalAmount = $request->input('total_amount', 0);

        $coupon = Coupon::where('code', $code)->first();

        if (!$coupon) {
            return response()->json(['success' => false, 'message' => 'Coupon not found']);
        }

        if (!$coupon->isValid(null, $totalAmount)) {
            return response()->json(['success' => false, 'message' => 'Coupon is not valid or requirements not met']);
        }

        return response()->json([
            'success' => true,
            'coupon' => [
                'code' => $coupon->code,
                'type' => $coupon->type, // fixed or percentage
                'value' => $coupon->value,
                'name' => $coupon->name
            ]
        ]);
    }

    public function searchCustomer(Request $request)
    {
        $q = trim($request->input('q', ''));
        $name = trim($request->input('name', ''));
        $phone = trim($request->input('phone', ''));
        $id = trim($request->input('customer_id', ''));

        if (empty($q) && empty($name) && empty($phone) && empty($id)) {
            return response()->json(['success' => false, 'message' => 'Query is empty']);
        }

        if (!empty($id)) {
            $customer = Customer::find($id);
        } else {
            // ⚠️  CRITICAL: phone & name are ENCRYPTED in the DB.
            // SQL LIKE queries search against ciphertext and NEVER match.
            // We MUST load all customers and filter after Laravel decrypts them.
            $cleanInputPhone = preg_replace('/[^0-9]/', '', $phone ?: $q);
            $nameQuery = strtolower($name ?: $q);

            $customer = Customer::all()->first(function ($cust) use ($cleanInputPhone, $nameQuery) {
                $decryptedPhone = strtolower((string) ($cust->phone ?? ''));
                $decryptedName = strtolower((string) ($cust->name ?? ''));
                $cleanCustPhone = preg_replace('/[^0-9]/', '', $decryptedPhone);

                // Match by phone digits
                if (
                    $cleanInputPhone && $cleanCustPhone &&
                    str_contains($cleanCustPhone, $cleanInputPhone)
                ) {
                    return true;
                }

                // Match by name (partial, case-insensitive)
                if (
                    $nameQuery && $nameQuery !== 'walk-in customer' &&
                    str_contains($decryptedName, $nameQuery)
                ) {
                    return true;
                }

                return false;
            });
        }

        if (!$customer) {
            return response()->json(['success' => false, 'message' => 'Customer not found']);
        }

        $hasMembership = $customer->membership_status === 'Active';
        $discountPercent = 0;
        if ($hasMembership) {
            $discountPercent = stripos($customer->membership_type, 'VIP') !== false ? 15 : 10;
        }

        $totalSpent = $customer->invoices()->sum('payable_amount');
        $lastInvoice = $customer->invoices()->latest()->first();
        $lastVisit = $lastInvoice ? $lastInvoice->created_at->format('d M, Y') : null;

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'membership_type' => $customer->membership_type,
                'membership_status' => $customer->membership_status,
                'discount_percent' => $discountPercent,
                'total_spent' => $totalSpent,
                'last_visit' => $lastVisit,
                'pending_balance' => (float)$customer->pending_balance,
            ],
        ]);
    }
}
