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
use App\Models\Place;
use App\Models\PosOrder;

class POSController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        $services = Service::all();
        $products = Product::where('current_stock', '>', 0)->get();
        $packages = ServicePackage::where('is_active', true)->get();
        $popularServices = Service::where('is_popular', true)->get();
        $places = Place::active()->orderBy('sort_order')->orderBy('id')->get();
        $customers = Customer::latest()->get();
        $canPay = auth()->user()->hasPermission('payment', 'access');

        return view('pos.index', compact(
            'categories',
            'services',
            'products',
            'packages',
            'popularServices',
            'places',
            'customers',
            'canPay'
        ));
    }

    public function storeCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'customer_type' => 'nullable|string|in:Regular,Student,Sweeper',
        ]);

        $customer = Customer::create([
            'name' => trim($validated['name']),
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'customer_type' => $validated['customer_type'] ?? 'Regular',
        ]);

        return response()->json([
            'success' => true,
            'customer' => [
                'id' => $customer->id,
                'code' => '#' . $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'customer_type' => $customer->customer_type,
                'pending_balance' => (float) ($customer->pending_balance ?? 0),
            ],
        ], 201);
    }

    public function storePosOrder(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'place_id' => 'required|exists:places,id',
            'items' => 'required|array|min:1',
            'items.*.id' => 'required',
            'items.*.type' => 'required|string',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.qty' => 'required|integer|min:1',
            'subtotal' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
        ]);

        $user = auth()->user();
        $staff = $user->resolveStaffProfile();
        $place = Place::findOrFail($validated['place_id']);
        $branchId = session('current_branch_id', $user->branch_id ?? 1);

        $order = PosOrder::create([
            'branch_id' => $branchId,
            'customer_id' => $validated['customer_id'],
            'place_id' => $place->id,
            'place_name' => $place->name,
            'staff_id' => $staff?->id,
            'user_id' => $user->id,
            'employee_name' => $staff?->name ?? $user->name,
            'items' => $validated['items'],
            'subtotal' => $validated['subtotal'],
            'discount' => $validated['discount'] ?? 0,
            'total_amount' => $validated['total_amount'],
            'status' => 'pending_payment',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Entry sent to POS Review (Pending Payment).',
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
            ],
        ], 201);
    }

    public function payment(?Customer $reviewCustomer = null, bool $isPosReview = false, ?PosOrder $posOrder = null)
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

        $reviewOrderPayload = $posOrder ? [
            'pos_order_id' => $posOrder->id,
            'customer_id' => $posOrder->customer_id,
            'customerName' => $posOrder->customer?->name ?? 'Walk-in Customer',
            'customerPhone' => $posOrder->customer?->phone ?? '',
            'pending_balance' => (float) ($posOrder->customer?->pending_balance ?? 0),
            'place_id' => $posOrder->place_id,
            'place_name' => $posOrder->place_name,
            'staff_id' => $posOrder->staff_id,
            'employee_name' => $posOrder->employee_name,
            'cart' => $this->normalizePosOrderItems($posOrder->items ?? []),
            'discount' => (float) ($posOrder->discount ?? 0),
        ] : null;

        return view('pos.payment', compact(
            'staff',
            'supportsExtraAmount',
            'supportsPearlCityFee',
            'pearlCityFeeAmount',
            'reviewCustomerPayload',
            'reviewOrderPayload',
            'isPosReview'
        ));
    }

    private function queryPosReviewOrders(Request $request)
    {
        $status = $request->input('status', 'pending_payment');
        if (!in_array($status, ['pending_payment', 'paid', 'all'], true)) {
            $status = 'pending_payment';
        }

        $query = PosOrder::with(['customer', 'place', 'staff', 'invoice'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('date')) {
            $query->whereDate('created_at', $request->input('date'));
        }

        if ($request->filled('staff_id')) {
            $query->where('staff_id', $request->input('staff_id'));
        }

        if ($request->filled('place_id')) {
            $query->where('place_id', $request->input('place_id'));
        }

        $search = strtolower(trim((string) $request->input('q', '')));

        return $query->get()
            ->reject(fn (PosOrder $order) => $order->customer && $order->customer->isSweeperOrStudent())
            ->filter(function (PosOrder $order) use ($search) {
                if ($search === '') {
                    return true;
                }
                $custName = strtolower((string) ($order->customer?->name ?? ''));
                $custCode = '#' . (string) $order->customer_id;
                $empName = strtolower((string) $order->employee_name);
                $placeName = strtolower((string) ($order->place_name ?? ''));

                return str_contains($custName, $search)
                    || str_contains($custCode, $search)
                    || str_contains((string) $order->customer_id, $search)
                    || str_contains($empName, $search)
                    || str_contains($placeName, $search);
            })
            ->values();
    }

    private function formatPosReviewOrder(PosOrder $order): array
    {
        return [
            'id' => $order->id,
            'status' => $order->status,
            'customer_id' => $order->customer_id,
            'customer_code' => '#' . $order->customer_id,
            'customer_name' => $order->customer?->name ?? 'Customer',
            'place_name' => $order->place_name ?? ($order->place?->name ?? '—'),
            'employee_name' => $order->employee_name,
            'items' => collect($this->normalizePosOrderItems($order->items ?? []))->map(fn ($i) => [
                'name' => $i['name'],
                'qty' => $i['qty'],
                'sub' => $i['sub'],
            ])->values(),
            'total_amount' => (float) $order->total_amount,
            'time_label' => $order->created_at?->format('g:i A') ?? '',
            'date_label' => $order->created_at?->format('M d, Y') ?? '',
            'paid_at_label' => $order->paid_at?->format('M d, g:i A'),
            'invoice_no' => $order->invoice?->invoice_no,
            'payment_url' => route('pos-review.order.payment', $order->id),
        ];
    }

    private function normalizePosOrderItems(?array $items): array
    {
        return array_values(array_map(function (array $item) {
            $item['qty'] = (int) ($item['qty'] ?? $item['quantity'] ?? 1);
            $item['price'] = (float) ($item['price'] ?? 0);
            $item['sub'] = (float) ($item['sub'] ?? $item['subtotal'] ?? ($item['price'] * $item['qty']));
            $item['origPrice'] = (float) ($item['origPrice'] ?? $item['original_price'] ?? $item['price']);
            $item['origSub'] = (float) ($item['origSub'] ?? $item['original_subtotal'] ?? ($item['origPrice'] * $item['qty']));
            $item['name'] = $item['name'] ?? $item['custom_name'] ?? 'Service';

            return $item;
        }, $items ?? []));
    }

    public function posReview(Request $request)
    {
        $orders = $this->queryPosReviewOrders($request)->map(fn (PosOrder $o) => $this->formatPosReviewOrder($o));
        $places = Place::orderBy('sort_order')->orderBy('id')->get();
        $employees = Staff::orderBy('id')->get();

        return view('pos.review', compact('orders', 'places', 'employees'));
    }

    public function posReviewFeed(Request $request)
    {
        $orders = $this->queryPosReviewOrders($request)->map(fn (PosOrder $o) => $this->formatPosReviewOrder($o));

        return response()->json([
            'success' => true,
            'orders' => $orders,
        ]);
    }

    public function posReviewOrderPayment(PosOrder $posOrder)
    {
        $posOrder->load('customer');
        if ($posOrder->customer && $posOrder->customer->isSweeperOrStudent()) {
            abort(403, 'Customers of type Sweeper or Student cannot be opened in POS Review.');
        }

        if ($posOrder->status === 'paid') {
            return redirect()->route('pos-review.index')->with('error', 'This entry has already been paid.');
        }

        return $this->payment($posOrder->customer, true, $posOrder);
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
            'pos_order_id'             => 'nullable|exists:pos_orders,id',
            'place_id'                 => 'nullable|exists:places,id',
            'place_name'               => 'nullable|string|max:120',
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
            $lockedPosOrder = null;
            if ($request->filled('pos_order_id')) {
                $lockedPosOrder = PosOrder::withoutGlobalScopes()
                    ->where('id', $request->input('pos_order_id'))
                    ->lockForUpdate()
                    ->first();

                if (!$lockedPosOrder) {
                    return response()->json(['success' => false, 'message' => 'POS order not found.'], 404);
                }
                if ($lockedPosOrder->status === 'paid') {
                    return response()->json(['success' => false, 'message' => 'This entry has already been paid.'], 409);
                }
            }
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
            } elseif ($lockedPosOrder && $lockedPosOrder->employee_name) {
                $staffNames = $lockedPosOrder->employee_name;
            }

            $placeId = $lockedPosOrder?->place_id ?? $request->input('place_id');
            $placeName = $lockedPosOrder?->place_name ?? $request->input('place_name');
            if (!$placeName && $placeId) {
                $placeName = Place::find($placeId)?->name;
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
                'staff_id' => !empty($request->staff_allocations)
                    ? $request->staff_allocations[0]['id']
                    : $lockedPosOrder?->staff_id,
                'staff_names' => empty($staffNames) ? null : $staffNames,
                'place_id' => $placeId,
                'place_name' => $placeName,
                'pos_order_id' => $lockedPosOrder?->id,
            ]);

            if ($lockedPosOrder) {
                $lockedPosOrder->update([
                    'status' => 'paid',
                    'invoice_id' => $invoice->id,
                    'paid_at' => now(),
                    'paid_by_user_id' => Auth::id(),
                ]);
            }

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

        if ($id !== '') {
            $customer = Customer::find($id);
            if (!$customer) {
                return response()->json(['success' => false, 'message' => 'Customer not found.']);
            }

            $payload = $this->customerLookupPayload($customer);

            return response()->json([
                'success' => true,
                'customer' => $payload,
                'customers' => [$payload],
            ]);
        }

        if ($name === '' && $phone === '') {
            $digits = preg_replace('/\D+/', '', $q) ?? '';
            if (strlen($digits) >= 7 && preg_match('/^[\d\s()+.-]+$/', $q)) {
                $phone = $q;
            } else {
                $name = $q;
            }
        }

        $nameQuery = $this->normalizeCustomerLookupName($name);
        $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
        $customers = Customer::query()->get();
        $matches = collect();

        if (strlen($phoneDigits) >= 7) {
            $normalizedPhone = $this->normalizeCustomerPhone($phone);
            $matches = $customers->map(function (Customer $customer) use ($normalizedPhone, $phoneDigits, $nameQuery) {
                $storedDigits = preg_replace('/\D+/', '', (string) ($customer->phone ?? '')) ?? '';
                $normalizedStoredPhone = $this->normalizeCustomerPhone((string) ($customer->phone ?? ''));
                $isExactPhone = $normalizedStoredPhone !== '' && $normalizedStoredPhone === $normalizedPhone;
                $isPartialPhone = $normalizedPhone !== '' && (
                    str_contains($normalizedStoredPhone, $normalizedPhone)
                    || str_contains($storedDigits, $phoneDigits)
                );

                if (!$isExactPhone && !$isPartialPhone) {
                    return null;
                }

                $customerName = $this->normalizeCustomerLookupName((string) $customer->name);
                $nameScore = $nameQuery === '' ? 0 : (
                    $customerName === $nameQuery ? 0 :
                    (str_starts_with($customerName, $nameQuery) ? 1 : (str_contains($customerName, $nameQuery) ? 2 : 3))
                );

                return [
                    'customer' => $customer,
                    'score' => [$isExactPhone ? 0 : 1, $nameScore, $customer->id],
                ];
            })->filter()->sortBy('score')->pluck('customer')->values();
        }

        if ($matches->isEmpty() && strlen($phoneDigits) < 7 && $nameQuery !== '' && $nameQuery !== 'walk-in customer') {
            $matches = $customers
                ->filter(function (Customer $customer) use ($nameQuery) {
                    $customerName = $this->normalizeCustomerLookupName((string) $customer->name);

                    return str_contains($customerName, $nameQuery);
                })
                ->sortBy(function (Customer $customer) use ($nameQuery) {
                    $customerName = $this->normalizeCustomerLookupName((string) $customer->name);

                    return [
                        $customerName === $nameQuery ? 0 : (str_starts_with($customerName, $nameQuery) ? 1 : 2),
                        $customer->id,
                    ];
                })
                ->values();
        }

        $payloads = $matches->take(10)->map(fn (Customer $customer) => $this->customerLookupPayload($customer))->values();

        if ($payloads->isEmpty()) {
            $message = $phoneDigits !== '' && strlen($phoneDigits) < 7 && $nameQuery === ''
                ? 'Enter at least 7 phone digits to verify a client.'
                : 'No matching client was found.';

            return response()->json([
                'success' => false,
                'message' => $message,
                'customers' => [],
            ]);
        }

        return response()->json([
            'success' => true,
            'customer' => $payloads->count() === 1 ? $payloads->first() : null,
            'customers' => $payloads,
        ]);
    }

    private function normalizeCustomerPhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = ltrim($digits, '0');

        if (str_starts_with($digits, '92') && strlen($digits) > 10) {
            $digits = substr($digits, 2);
        }

        return strlen($digits) > 10 ? substr($digits, -10) : $digits;
    }

    private function normalizeCustomerLookupName(string $name): string
    {
        return Str::lower(trim(preg_replace('/\s+/u', ' ', $name) ?? $name));
    }

    private function customerLookupPayload(Customer $customer): array
    {
        $lastInvoice = $customer->invoices()->with('items.itemizable')->latest()->first();
        $recentItems = $lastInvoice
            ? $lastInvoice->items
                ->map(fn (InvoiceItem $item) => $item->custom_name ?: $item->itemizable?->name)
                ->filter()
                ->take(4)
                ->values()
                ->all()
            : [];
        $hasMembership = $customer->membership_status === 'Active';

        return [
            'id' => $customer->id,
            'code' => '#' . $customer->id,
            'name' => $customer->name,
            'phone' => $customer->phone,
            'membership_type' => $customer->membership_type,
            'membership_status' => $customer->membership_status,
            'discount_percent' => $hasMembership
                ? (stripos((string) $customer->membership_type, 'VIP') !== false ? 15 : 10)
                : 0,
            'total_spent' => $customer->invoices()->sum('payable_amount'),
            'last_visit' => $lastInvoice?->created_at?->format('d M, Y'),
            'recent_items' => $recentItems,
            'pending_balance' => (float) ($customer->pending_balance ?? 0),
        ];
    }
}
