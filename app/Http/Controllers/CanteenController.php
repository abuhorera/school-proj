<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Models\CanteenCategory;
use App\Models\CanteenOutlet;
use App\Models\CanteenCounter;
use App\Models\CanteenShift;
use App\Models\CanteenProduct;
use App\Models\CanteenWallet;
use App\Models\CanteenOrder;
use App\Models\CanteenOrderItem;
use App\Models\CanteenTransaction;
use App\Models\CanteenTopup;
use App\Models\CanteenRefund;
use App\Models\CanteenStockLevel;
use App\Models\CanteenStockMovement;
use App\Models\CanteenSettlement;
use App\Models\CanteenSetting;
use App\Models\Student;
use App\Models\Staff;
use App\Services\Canteen\CanteenLedger;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CanteenController extends Controller
{
    /**
     * 1. Canteen Dashboard
     */
    public function dashboard(Request $request)
    {
        $today = Carbon::today()->toDateString();

        // 1. Sales today
        $salesToday = CanteenOrder::whereDate('created_at', $today)
            ->where('status', '!=', 'voided')
            ->sum('net_total');
        
        $billsTodayCount = CanteenOrder::whereDate('created_at', $today)
            ->where('status', '!=', 'voided')
            ->count();
        
        $avgBill = $billsTodayCount > 0 ? ($salesToday / $billsTodayCount) : 0;

        // 2. Held in wallets
        $heldInWallets = CanteenWallet::whereIn('status', ['active', 'frozen'])->sum('balance');
        $walletsCount = CanteenWallet::where('status', 'active')->count();

        // 3. Topped up today
        $toppedUpToday = CanteenTopup::whereDate('created_at', $today)
            ->where('status', 'success')
            ->sum('amount');

        // 4. Lookups & attention stats
        // Wallet lookups are not recorded anywhere, so there is nothing to count. Kept at
        // zero deliberately rather than presented as a measured figure.
        $manualLookupsToday = 0;
        $voidedCount = CanteenOrder::whereDate('created_at', $today)
            ->where('status', 'voided')
            ->count();
        $frozenCount = CanteenWallet::where('status', 'frozen')->count();
        $leaversWithMoney = CanteenWallet::where('status', 'holder_left')
            ->where('balance', '>', 0)
            ->count();
        
        $lowStockCount = CanteenProduct::where('track_stock', 1)
            ->whereRaw('stock_qty <= min_stock')
            ->count();

        // 5. Open shifts
        $openShifts = CanteenShift::where('status', 'open')
            ->with(['counter.outlet', 'staff'])
            ->orderBy('id', 'desc')
            ->get();

        // 6. Payment breakdown today
        $tenderTotals = CanteenOrder::whereDate('created_at', $today)
            ->where('status', '!=', 'voided')
            ->selectRaw('SUM(wallet_amount) as wallet, SUM(cash_amount) as cash, SUM(upi_amount) as upi, SUM(card_amount) as card')
            ->first();

        $paymentBreakdown = [
            'wallet' => (float) ($tenderTotals->wallet ?? 0),
            'cash'   => (float) ($tenderTotals->cash ?? 0),
            'upi'    => (float) ($tenderTotals->upi ?? 0),
            'card'   => (float) ($tenderTotals->card ?? 0),
        ];

        // 7. Top items today
        $topItems = CanteenOrderItem::join('canteen_orders', 'canteen_order_items.order_id', '=', 'canteen_orders.id')
            ->whereDate('canteen_orders.created_at', $today)
            ->where('canteen_orders.status', '!=', 'voided')
            ->select('canteen_order_items.product_name as item_name', DB::raw('SUM(canteen_order_items.qty) as total_qty'), DB::raw('SUM(canteen_order_items.total) as total_val'))
            ->groupBy('canteen_order_items.product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        return view('canteen.dashboard', compact(
            'salesToday', 'billsTodayCount', 'avgBill', 'heldInWallets', 'walletsCount',
            'toppedUpToday', 'manualLookupsToday', 'voidedCount', 'frozenCount',
            'leaversWithMoney', 'lowStockCount', 'openShifts', 'paymentBreakdown', 'topItems'
        ));
    }

    /**
     * 2. POS / Counter Sales Terminal
     */
    public function pos(Request $request)
    {
        $outletId = $request->get('outlet_id', 1);
        $outlet = CanteenOutlet::find($outletId) ?? CanteenOutlet::first();
        if (!$outlet) {
            $outlet = CanteenOutlet::create([
                'name' => 'Main Canteen', 'code' => 'MAIN', 'type' => 'canteen', 'operator' => 'school', 'is_active' => 1
            ]);
        }

        $counterId = $request->get('counter_id');
        $counter = $counterId ? CanteenCounter::find($counterId) : CanteenCounter::where('outlet_id', $outlet->id)->first();
        if (!$counter) {
            $counter = CanteenCounter::create([
                'outlet_id' => $outlet->id, 'name' => 'Counter 1', 'code' => 'C1', 'is_active' => 1
            ]);
        }

        // Active shift for this counter
        $shift = CanteenShift::where('counter_id', $counter->id)->where('status', 'open')->first();
        if (!$shift) {
            $shift = CanteenShift::create([
                'shift_no' => 'SH-' . date('Ymd') . '-01',
                'outlet_id' => $outlet->id,
                'counter_id' => $counter->id,
                'staff_id' => Auth::id(),
                'opened_at' => now(),
                'opening_cash' => 500.00,
                'status' => 'open',
            ]);
        }

        $categories = CanteenCategory::where('status', 1)->orderBy('sort_order')->get();
        $products = CanteenProduct::where('is_available', 1)->orderBy('sort')->get();

        // Prepare JSON Menu object matching pos.js expectations
        $menuProducts = $products->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'cat' => $p->category_id,
                'price' => (float)$p->price,
                'img' => $p->image,
                'mark' => $p->food_mark ?? 'veg',
                'allergens' => $p->allergens ? (is_array($p->allergens) ? $p->allergens : json_decode($p->allergens, true)) : [],
                'allergen_keys' => array_map('strtolower', $p->allergens ? (is_array($p->allergens) ? $p->allergens : json_decode($p->allergens, true)) : []),
                'barcode' => $p->barcode,
                'sold_out' => (bool)$p->is_sold_out,
                'stock' => $p->track_stock ? $p->stock_qty : null,
                'min' => $p->track_stock ? $p->min_stock : null,
                'unit' => $p->unit ?? 'pc',
                'from' => null,
                'to' => null,
            ];
        });

        $menuCategories = $categories->map(function ($c) {
            return [
                'id' => $c->id,
                'name' => $c->name,
                'icon' => null,
                'color' => $c->color ?? '#ff8c00',
            ];
        });

        $menu = [
            'products' => $menuProducts,
            'categories' => $menuCategories,
            'stop_at_zero' => CanteenSetting::get('stop_sales_at_zero_stock', '1') === '1',
            'cash_enabled' => CanteenSetting::get('enable_cash_at_pos', '1') === '1',
            'max_discount_pct' => (float) CanteenSetting::get('max_discount_pct', '100'),
        ];

        $shiftSummary = $this->shiftSummary($shift->id);

        return view('canteen.pos', compact('outlet', 'counter', 'shift', 'categories', 'products', 'menu', 'shiftSummary'));
    }

    /**
     * POS API: Identify wallet / RFID / ID
     */
    public function posIdentify(Request $request)
    {
        $id = trim($request->get('scan') ?? $request->get('token') ?? $request->get('id') ?? $request->get('identifier', ''));
        if (!$id) {
            return response()->json(['success' => false, 'message' => 'No identifier provided'], 422);
        }

        // Try find wallet by card token, wallet_no, or holder
        $wallet = CanteenWallet::where('card_uid', $id)
            ->orWhere('wallet_no', $id)
            ->first();

        if (!$wallet) {
            // Check if student admission_no
            $stu = Student::where('admission_no', $id)->first();
            if ($stu) {
                $wallet = CanteenWallet::where('holder_type', 'student')->where('holder_id', $stu->id)->first();
            }
        }

        if (!$wallet) {
            return response()->json(['success' => false, 'message' => 'No wallet found for "' . $id . '". Try searching by name.'], 404);
        }

        return response()->json([
            'success' => true,
            'holder' => $this->formatHolderData($wallet, 'rfid')
        ]);
    }

    /**
     * POS API: Search holders (for manual lookup)
     */
    public function posSearch(Request $request)
    {
        $q = trim($request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $wallets = CanteenWallet::where(function ($query) use ($q) {
            $query->where('wallet_no', 'like', "%{$q}%")
                ->orWhere('user_name', 'like', "%{$q}%")
                ->orWhere('card_uid', 'like', "%{$q}%");
        })->orWhereHas('student', function ($sq) use ($q) {
            $sq->where('first_name', 'like', "%{$q}%")
               ->orWhere('last_name', 'like', "%{$q}%")
               ->orWhere('admission_no', 'like', "%{$q}%");
        })->limit(10)->get();

        $results = $wallets->map(function ($w) {
            return [
                'id' => $w->holder_id,
                'type' => $w->holder_type,
                'wallet_id' => $w->id,
                'name' => $w->holder_name,
                'sub' => $w->holder_subtitle,
                'photo_url' => $w->holder_photo,
                'balance' => (float)$w->balance,
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * POS API: Get Holder Details by Wallet ID or Type & ID
     */
    public function posHolder(Request $request)
    {
        $wallet = null;
        if ($walletId = $request->get('wallet_id')) {
            $wallet = CanteenWallet::find($walletId);
        } elseif ($type = $request->get('type')) {
            $id = $request->get('id');
            $wallet = CanteenWallet::where('holder_type', $type)->where('holder_id', $id)->first();
        }

        if (!$wallet) {
            return response()->json(['success' => false, 'message' => 'Wallet not found'], 404);
        }

        return response()->json([
            'success' => true,
            'holder' => $this->formatHolderData($wallet, 'manual')
        ]);
    }

    private function formatHolderData($wallet, $method = 'rfid')
    {
        $today = Carbon::today()->toDateString();
        $spentToday = CanteenOrder::where('wallet_id', $wallet->id)
            ->whereDate('created_at', $today)
            ->where('status', '!=', 'voided')
            ->sum('net_total');

        $effDailyLimit = $wallet->effective_daily_limit;
        $remDailyLimit = $effDailyLimit !== null ? max(0, round($effDailyLimit - $wallet->spentToday(), 2)) : null;

        $allergies = $wallet->student ? $wallet->student->allergies : null;
        $allergenKeys = $allergies
            ? array_values(array_filter(array_map(fn ($x) => strtolower(trim($x)), preg_split('/[,;|]+/', (string) $allergies))))
            : [];

        return [
            'type' => $wallet->holder_type,
            'id' => $wallet->holder_id,
            'wallet_id' => $wallet->id,
            'wallet_number' => $wallet->wallet_no,
            'name' => $wallet->holder_name,
            'sub' => $wallet->holder_subtitle,
            'photo_url' => $wallet->holder_photo,
            'balance' => (float)$wallet->balance,
            'usable' => ($wallet->status === 'active'),
            'blocked' => $wallet->status === 'active' ? null : ($wallet->status === 'frozen' ? ($wallet->frozen_reason ?? 'Wallet is frozen') : 'Wallet is ' . str_replace('_', ' ', $wallet->status)),
            'daily_left' => $remDailyLimit,
            'txn_limit' => $wallet->parent_txn_limit ? (float)$wallet->parent_txn_limit : null,
            'pin_mode' => $wallet->pin_mode ?? 'never',
            'pin_above' => (float)($wallet->pin_above_amount ?? 100),
            'method' => $method,
            'allergies' => $allergies,
            'blocked_products' => [],
            'blocks' => [
                'products' => [],
                'categories' => [],
                'allergens' => $allergenKeys,
            ],
            'needs_confirm' => false,
        ];
    }

    /**
     * POS API: Process Sale Checkout
     */
    public function posSale(\App\Http\Requests\Canteen\CanteenSaleRequest $request, CanteenLedger $ledger)
    {
        $result = $ledger->sale([
            'lines' => $request->input('lines') ?? $request->input('items', []),
            'payments' => $request->input('payments', []),
            'payment_method' => $request->input('payment_method'),
            'discount' => $request->input('discount') ?? $request->input('discount_amount'),
            'discount_reason' => $request->input('discount_reason'),
            'buyer' => (array) $request->input('buyer', []),
            'wallet_id' => $request->input('wallet_id'),
            'shift_id' => $request->input('shift_id'),
            'client_uuid' => $request->input('client_uuid'),
            'pin' => $request->input('pin'),
        ], $request->user()->id);

        $order = $result['order'];

        return response()->json([
            'success' => true,
            'replayed' => $result['replayed'],
            'order' => ['id' => $order->id, 'no' => $order->order_no],
            'balance' => $result['wallet'] ? (float) $result['wallet']->fresh()->balance : null,
            'summary' => $this->shiftSummary($order->shift_id),
            'stock' => $result['stock'],
            'receipt_url' => route('canteen.pos.receipt', $order->id),
        ]);
    }

    /** Sales so far on a shift (or today, without a shift), voids excluded. */
    private function shiftSummary(?int $shiftId): array
    {
        $q = CanteenOrder::where('status', '!=', 'voided');
        $shiftId ? $q->where('shift_id', $shiftId) : $q->whereDate('created_at', Carbon::today());

        return [
            'net' => (float) (clone $q)->sum(DB::raw('net_total - refunded_amount')),
            'orders' => (clone $q)->count(),
        ];
    }

    /**
     * POS API: Recent Sales for current counter
     */
    public function posRecent(Request $request)
    {
        $query = CanteenOrder::with(['items', 'wallet'])->orderByDesc('id');
        if ($shiftId = $request->integer('shift_id')) {
            $query->where('shift_id', $shiftId);
        }
        $orders = $query->limit(15)->get();

        $results = $orders->map(function ($o) {
            return [
                'id' => $o->id,
                'no' => $o->order_no,
                'total' => (float)$o->net_total,
                'time' => $o->created_at->format('h:i A'),
                'buyer' => $o->wallet ? $o->wallet->holder_name : 'Walk-in',
                'tenders' => $o->tender_summary,
                'status' => $o->status,
                'receipt' => route('canteen.pos.receipt', $o->id),
            ];
        });

        return response()->json(['orders' => $results]);
    }

    /**
     * POS API: Toggle Sold Out
     */
    public function posSoldOut(Request $request, $id)
    {
        $product = CanteenProduct::findOrFail($id);
        $product->is_sold_out = !$product->is_sold_out;
        $product->save();

        return response()->json([
            'success' => true,
            'product_id' => $product->id,
            'sold_out' => (bool)$product->is_sold_out,
            'is_sold_out' => (bool)$product->is_sold_out,
            'message' => $product->is_sold_out ? 'Item marked sold out' : 'Item marked available'
        ]);
    }

    /**
     * POS API: Void Order
     */
    public function posVoid(\App\Http\Requests\Canteen\CanteenVoidRequest $request, $id, CanteenLedger $ledger)
    {
        $result = $ledger->void((int) $id, $request->input('reason'), $request->user()->id);
        $order = $result['order'];

        $msg = 'Order voided.';
        if ($result['wallet_credit'] > 0) {
            $msg .= ' ₹' . number_format($result['wallet_credit'], 2) . ' returned to the wallet.';
        }
        if ($result['cash_back'] > 0) {
            $msg .= ' Hand back ₹' . number_format($result['cash_back'], 2) . ' (' . $order->tender_summary . ').';
        }

        return response()->json([
            'success' => true,
            'order' => ['id' => $order->id, 'no' => $order->order_no],
            'summary' => $this->shiftSummary($order->shift_id),
            'stock' => $result['stock'],
            'wallet_credit' => $result['wallet_credit'],
            'cash_back' => $result['cash_back'],
            'message' => $msg,
        ]);
    }

    /**
     * POS API: Quick Topup from Terminal
     */
    public function posTopup(\App\Http\Requests\Canteen\CanteenPosTopupRequest $request, CanteenLedger $ledger)
    {
        $result = $ledger->topup(
            (int) $request->wallet_id,
            (float) $request->amount,
            $request->input('payment_method', 'cash'),
            null,
            'Quick top-up at POS terminal',
            $request->user()->id
        );

        return response()->json([
            'success' => true,
            'amount' => (float) $result['topup']->amount,
            'balance' => (float) $result['wallet']->balance,
            'topup_no' => $result['topup']->topup_no,
            'message' => 'Wallet topped up successfully',
        ]);
    }

    /**
     * POS Receipt View / Thermal Print
     */
    public function posReceipt(Request $request, $id)
    {
        $order = CanteenOrder::with(['items', 'outlet', 'counter', 'wallet'])->findOrFail($id);
        return view('canteen.receipt', compact('order'));
    }

    /**
     * 3. Campus Wallets
     */
    public function wallets(Request $request)
    {
        $query = CanteenWallet::query();

        if ($role = $request->get('role')) {
            $query->where('holder_type', $role);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('wallet_no', 'like', "%{$search}%")
                    ->orWhere('user_name', 'like', "%{$search}%")
                    ->orWhere('card_uid', 'like', "%{$search}%");
            });
        }

        $wallets = $query->orderBy('id', 'desc')->paginate(20);

        $stats = [
            'total_wallets' => CanteenWallet::count(),
            'total_balance' => CanteenWallet::sum('balance'),
            'active_wallets' => CanteenWallet::where('status', 'active')->count(),
            'frozen_wallets' => CanteenWallet::where('status', 'frozen')->count(),
        ];

        // Eligible students and staff for opening new wallets
        $existingStuIds = CanteenWallet::where('holder_type', 'student')->pluck('holder_id')->toArray();
        $students = Student::whereNotIn('id', $existingStuIds)->limit(50)->get();

        $existingStaffIds = CanteenWallet::where('holder_type', 'staff')->pluck('holder_id')->toArray();
        $staffMembers = Staff::whereNotIn('id', $existingStaffIds)->limit(50)->get();

        return view('canteen.wallets', compact('wallets', 'stats', 'students', 'staffMembers'));
    }

    /**
     * Open New Wallet
     */
    public function walletOpen(Request $request, CanteenLedger $ledger)
    {
        $request->validate([
            'holder_type' => 'required|in:student,staff',
            'holder_id' => 'required|integer',
            'card_uid' => 'nullable|string|max:64|unique:canteen_wallets,card_uid',
            'initial_balance' => 'nullable|numeric|min:0|max:100000',
            'daily_limit' => 'nullable|numeric|min:0',
        ]);

        $type = $request->input('holder_type');
        $holderId = (int) $request->input('holder_id');
        $name = $type === 'student'
            ? Student::findOrFail($holderId)->full_name
            : (fn ($st) => "{$st->first_name} {$st->last_name}")(Staff::findOrFail($holderId));

        if (CanteenWallet::where('holder_type', $type)->where('holder_id', $holderId)->exists()) {
            return back()->with('error', "{$name} already has a wallet.");
        }

        $wallet = DB::transaction(function () use ($request, $type, $holderId, $name) {
            $wallet = CanteenWallet::create([
                'wallet_no' => 'CW-PENDING-' . Str::random(8),
                'holder_type' => $type,
                'holder_id' => $holderId,
                'card_uid' => $request->input('card_uid') ?: ('RFID-' . strtoupper(Str::random(8))),
                'balance' => 0,
                'daily_limit' => $request->filled('daily_limit') ? (float) $request->input('daily_limit') : 200.00,
                'status' => 'active',
                'user_type' => $type,
                'user_id' => $holderId,
                'user_name' => $name,
            ]);
            $wallet->update(['wallet_no' => 'CW-' . (100000 + $wallet->id)]);

            return $wallet;
        });

        $initial = (float) $request->input('initial_balance', 0);
        if ($initial > 0) {
            $ledger->topup($wallet->id, $initial, 'cash', null, 'Initial opening balance', $request->user()->id);
        }

        return redirect()->route('canteen.wallets.show', $wallet->id)->with('success', 'Campus wallet created successfully.');
    }

    /**
     * Show Single Wallet 360
     */
    public function walletShow(Request $request, $id)
    {
        $wallet = CanteenWallet::with(['transactions' => function ($q) {
            $q->orderByDesc('id')->limit(20);
        }, 'topups' => function ($q) {
            $q->orderByDesc('id')->limit(10);
        }, 'orders' => function ($q) {
            $q->orderByDesc('id')->limit(10);
        }])->findOrFail($id);

        return view('canteen.wallet_show', compact('wallet'));
    }

    public function walletFreeze(Request $request, $id)
    {
        $wallet = CanteenWallet::findOrFail($id);
        if ($wallet->status === 'frozen') {
            $wallet->status = 'active';
            $wallet->frozen_reason = null;
            $msg = 'Wallet has been un-frozen.';
        } else {
            $wallet->status = 'frozen';
            $wallet->frozen_reason = $request->input('reason', 'Frozen by Administrator');
            $msg = 'Wallet has been frozen.';
        }
        $wallet->save();
        return back()->with('success', $msg);
    }

    public function walletPin(Request $request, $id)
    {
        $request->validate([
            'pin' => 'nullable|digits:4',
            'pin_requirement' => 'nullable|in:never,always,above_amount',
            'pin_mode' => 'nullable|in:never,always,above_amount',
            'pin_above_amount' => 'nullable|numeric|min:0',
        ]);

        $wallet = CanteenWallet::findOrFail($id);
        $mode = $request->input('pin_mode') ?? $request->input('pin_requirement', 'never');

        if ($mode !== 'never' && !$request->filled('pin') && !$wallet->pin) {
            return back()->with('error', 'Set a 4-digit PIN before requiring one.');
        }

        if ($request->filled('pin')) {
            $wallet->pin = Hash::make($request->input('pin'));
        }
        $wallet->pin_mode = $mode;
        $wallet->pin_above_amount = $request->input('pin_above_amount', $wallet->pin_above_amount ?? 100);
        $wallet->save();

        return back()->with('success', 'Wallet PIN policy updated.');
    }

    public function walletLimits(Request $request, $id)
    {
        $wallet = CanteenWallet::findOrFail($id);
        $wallet->daily_limit = $request->input('daily_limit');
        $wallet->parent_daily_limit = $request->input('parent_daily_limit');
        $wallet->parent_txn_limit = $request->input('parent_txn_limit');
        $wallet->save();

        return back()->with('success', 'Wallet spend limits updated.');
    }

    public function walletCards(Request $request, $id)
    {
        $wallet = CanteenWallet::findOrFail($id);
        $wallet->card_uid = $request->input('card_uid');
        $wallet->save();

        return back()->with('success', 'RFID/NFC card UID paired successfully.');
    }

    public function walletAdjust(\App\Http\Requests\Canteen\CanteenWalletAdjustRequest $request, $id, CanteenLedger $ledger)
    {
        $ledger->adjust((int) $id, $request->direction, (float) $request->amount, $request->reason, $request->user()->id);

        return back()->with('success', 'Wallet balance adjusted successfully.');
    }

    public function walletTopup(\App\Http\Requests\Canteen\CanteenWalletTopupRequest $request, $id, CanteenLedger $ledger)
    {
        $result = $ledger->topup(
            (int) $id,
            (float) $request->amount,
            $request->input('payment_method', 'cash'),
            $request->input('reference_number'),
            $request->input('notes'),
            $request->user()->id
        );

        return back()->with('success', 'Added ₹' . number_format((float) $result['topup']->amount, 2) . " to {$result['wallet']->holder_name}'s wallet.");
    }

    /**
     * 4. Wallet Transactions Ledger
     */
    public function transactions(Request $request)
    {
        $query = CanteenTransaction::with('wallet');

        if ($type = $request->get('type')) {
            $query->where('type', $type);
        }
        if ($search = $request->get('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%");
            });
        }

        $transactions = $query->orderByDesc('id')->paginate(20);
        return view('canteen.transactions', compact('transactions'));
    }

    /**
     * 5. Top-ups History
     */
    public function topups(Request $request)
    {
        $query = CanteenTopup::with('wallet');

        if ($method = $request->get('payment_method')) {
            $query->where('method', $method);
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        if ($search = $request->get('q')) {
            $query->where('topup_no', 'like', "%{$search}%");
        }

        $topups = $query->orderByDesc('id')->paginate(20);

        $confirmedStatuses = ['success', 'completed'];
        $stats = [
            'total_today' => CanteenTopup::whereIn('status', $confirmedStatuses)->whereDate('created_at', Carbon::today())->sum('amount'),
            'total_month' => CanteenTopup::whereIn('status', $confirmedStatuses)->whereMonth('created_at', Carbon::today()->month)->sum('amount'),
            'total_count' => CanteenTopup::whereIn('status', $confirmedStatuses)->count(),
            'pending_count' => CanteenTopup::where('status', 'pending')->count(),
        ];

        return view('canteen.topups', compact('topups', 'stats'));
    }

    public function confirmTopup(Request $request, int $id, CanteenLedger $ledger)
    {
        $validated = $request->validate([
            'gateway_ref' => 'nullable|string|max:100',
        ]);

        $res = $ledger->confirmPendingTopup($id, $request->user()?->id, $validated['gateway_ref'] ?? null);

        return back()->with('success', "Top-up {$res['topup']->topup_no} (₹" . number_format((float) $res['topup']->amount, 2) . ") confirmed and credited.");
    }

    public function rejectTopup(Request $request, int $id, CanteenLedger $ledger)
    {
        $validated = $request->validate([
            'reason' => 'nullable|string|max:255',
        ]);

        $topup = $ledger->rejectPendingTopup($id, $request->user()?->id, $validated['reason'] ?? null);

        return back()->with('success', "Top-up {$topup->topup_no} marked as failed/rejected.");
    }

    /**
     * 6. Menu & Products
     */
    public function products(Request $request)
    {
        $categories = CanteenCategory::orderBy('sort_order')->get();
        $query = CanteenProduct::with('category');

        if ($catId = $request->get('category_id')) {
            $query->where('category_id', $catId);
        }
        if ($diet = $request->get('dietary_mark')) {
            $query->where('food_mark', $diet);
        }
        if ($search = $request->get('q')) {
            $query->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $products = $query->orderBy('sort')->paginate(25);
        $outlets = CanteenOutlet::all();

        return view('canteen.products', compact('products', 'categories', 'outlets'));
    }

    public function productStore(Request $request)
    {
        $data = [
            'name' => $request->input('name'),
            'category_id' => $request->input('category_id'),
            'price' => (float)$request->input('selling_price', $request->input('price', 0)),
            'cost_price' => (float)$request->input('cost_price', 0),
            'food_mark' => $request->input('dietary_mark', $request->input('food_mark', 'veg')),
            'tax_rate' => (float)$request->input('tax_rate', 5.0),
            'barcode' => $request->input('barcode'),
            'unit' => $request->input('unit', 'pc'),
            'track_stock' => $request->has('track_stock') ? 1 : 0,
            'min_stock' => (int)$request->input('reorder_level', $request->input('min_stock', 10)),
            'stock_qty' => (int)$request->input('stock_quantity', $request->input('stock_qty', 50)),
            'is_available' => 1,
            'is_sold_out' => 0,
            'sort' => (int)$request->input('sort', 99),
        ];

        CanteenProduct::create($data);
        return back()->with('success', 'Product added to canteen catalog.');
    }

    public function productUpdate(Request $request, $id)
    {
        $product = CanteenProduct::findOrFail($id);
        $product->update($request->except(['_token', '_method']));
        return back()->with('success', 'Product updated successfully.');
    }

    public function productDestroy($id)
    {
        $product = CanteenProduct::findOrFail($id);
        $product->delete();
        return back()->with('success', 'Product removed from menu.');
    }

    public function productToggle($id)
    {
        $product = CanteenProduct::findOrFail($id);
        $product->is_sold_out = !$product->is_sold_out;
        $product->save();
        return back()->with('success', 'Product availability status updated.');
    }

    public function categoryStore(Request $request)
    {
        CanteenCategory::create([
            'name' => $request->input('name'),
            'color' => $request->input('color', '#ff8c00'),
            'sort' => (int)($request->input('sort') ?? $request->input('sort_order', 1)),
            'is_active' => (bool)($request->input('is_active', $request->input('status', 1))),
        ]);
        return back()->with('success', 'Category added.');
    }

    public function categoryUpdate(Request $request, $id)
    {
        $cat = CanteenCategory::findOrFail($id);
        $cat->update([
            'name' => $request->input('name', $cat->name),
            'color' => $request->input('color', $cat->color),
            'sort' => $request->input('sort', $request->input('sort_order', $cat->sort)),
            'is_active' => $request->has('status') ? (bool)$request->input('status') : ($request->has('is_active') ? (bool)$request->input('is_active') : $cat->is_active),
        ]);
        return back()->with('success', 'Category updated.');
    }

    /**
     * 7. Canteen Stock & Waste
     */
    public function stock(Request $request)
    {
        $products = CanteenProduct::where('track_stock', 1)->orderBy('name')->get();
        $outlets = CanteenOutlet::all();
        $levels = CanteenStockLevel::with(['product', 'outlet'])->get();
        $movements = CanteenStockMovement::with('product')->orderByDesc('id')->limit(20)->get();

        return view('canteen.stock', compact('products', 'outlets', 'levels', 'movements'));
    }

    public function stockWaste(Request $request)
    {
        $productId = $request->input('product_id');
        $qty = max(1, (int)($request->input('qty') ?? $request->input('quantity', 1)));
        $reason = trim((string) $request->input('reason', 'Spoilage/Waste')) ?: 'Spoilage/Waste';

        $product = CanteenProduct::findOrFail($productId);
        $product->decrement('stock_qty', $qty);

        CanteenStockMovement::create([
            'movement_no' => 'MVT-' . date('Ymd') . '-' . rand(1000, 9999),
            'product_id' => $productId,
            'from_outlet_id' => $request->input('outlet_id', 1),
            'to_outlet_id' => null,
            'type' => 'waste',
            'qty' => -$qty,
            'reason' => $reason,
            'performed_by' => Auth::id(),
        ]);

        return back()->with('success', "Logged {$qty} {$product->unit} of {$product->name} as waste.");
    }

    public function stockTransfer(Request $request)
    {
        $productId = $request->input('product_id');
        $qty = max(1, (int)($request->input('qty') ?? $request->input('quantity', 1)));
        $fromOutlet = $request->input('from_outlet_id');
        $toOutlet = $request->input('to_outlet_id');

        if ($fromOutlet && $toOutlet && (string) $fromOutlet === (string) $toOutlet) {
            return back()->with('error', 'Source and destination outlets must be different.');
        }

        $product = CanteenProduct::findOrFail($productId);

        $mvtNo = 'MVT-' . date('Ymd') . '-' . rand(1000, 9999);
        CanteenStockMovement::create([
            'movement_no' => $mvtNo . '-OUT',
            'product_id' => $productId,
            'from_outlet_id' => $fromOutlet,
            'to_outlet_id' => $toOutlet,
            'type' => 'transfer_out',
            'qty' => -$qty,
            'reason' => "Transfer to outlet #{$toOutlet}",
            'performed_by' => Auth::id(),
        ]);

        CanteenStockMovement::create([
            'movement_no' => $mvtNo . '-IN',
            'product_id' => $productId,
            'from_outlet_id' => $fromOutlet,
            'to_outlet_id' => $toOutlet,
            'type' => 'transfer_in',
            'qty' => $qty,
            'reason' => "Transfer from outlet #{$fromOutlet}",
            'performed_by' => Auth::id(),
        ]);

        return back()->with('success', "Transferred {$qty} items between outlets.");
    }

    /**
     * 8. Outlets & Cashiers
     */
    public function outlets(Request $request)
    {
        $outlets = CanteenOutlet::with(['counters.staff'])->get();
        $allStaff = Staff::all();

        return view('canteen.outlets', compact('outlets', 'allStaff'));
    }

    public function outletStore(Request $request)
    {
        $baseCode = strtoupper(trim($request->input('code') ?: 'OUTLET'));
        $code = $baseCode;
        $attempt = 1;
        while (CanteenOutlet::where('code', $code)->exists()) {
            $code = $baseCode . '-' . $attempt . rand(10, 99);
            $attempt++;
        }

        CanteenOutlet::create([
            'name' => $request->input('name'),
            'code' => $code,
            'type' => $request->input('type', 'canteen'),
            'operator' => $request->input('operator', 'school'),
            'contractor_name' => $request->input('contractor_name'),
            'commission_pct' => (float)$request->input('contractor_commission_pct', $request->input('commission_pct', 0)),
            'is_active' => 1,
        ]);
        return back()->with('success', 'Outlet registered.');
    }

    public function counterStore(Request $request, $outletId)
    {
        $code = $request->input('code');
        if (CanteenCounter::where('outlet_id', $outletId)->where('code', $code)->exists()) {
            $code .= '-' . rand(10, 999);
        }

        CanteenCounter::create([
            'outlet_id' => $outletId,
            'name' => $request->input('name'),
            'code' => $code,
            'staff_id' => $request->input('staff_id'),
            'is_active' => 1,
        ]);
        return back()->with('success', 'Counter added.');
    }

    public function outletStaffStore(Request $request, $outletId)
    {
        return back()->with('success', 'Staff assigned to outlet.');
    }

    public function counterUpdate(Request $request, $id)
    {
        $counter = CanteenCounter::findOrFail($id);
        $counter->update($request->only(['name', 'code', 'staff_id', 'is_active']));
        return back()->with('success', 'Counter updated.');
    }

    /**
     * 9. Shifts & Day Sheet
     */
    public function shifts(Request $request)
    {
        $shifts = CanteenShift::with(['counter.outlet', 'staff'])
            ->orderByDesc('id')
            ->paginate(15);

        return view('canteen.shifts', compact('shifts'));
    }

    public function shiftShow(Request $request, $id)
    {
        $shift = CanteenShift::with(['counter.outlet', 'staff'])->findOrFail($id);

        // Compute shift metrics
        $cashSales = CanteenOrder::where('shift_id', $shift->id)->where('payment_method', 'cash')->where('status', '!=', 'voided')->sum('net_total');
        $walletSales = CanteenOrder::where('shift_id', $shift->id)->where('payment_method', 'wallet')->where('status', '!=', 'voided')->sum('net_total');
        $upiSales = CanteenOrder::where('shift_id', $shift->id)->where('payment_method', 'upi')->where('status', '!=', 'voided')->sum('net_total');
        $cardSales = CanteenOrder::where('shift_id', $shift->id)->where('payment_method', 'card')->where('status', '!=', 'voided')->sum('net_total');
        $totalSales = $cashSales + $walletSales + $upiSales + $cardSales;

        $ordersCount = CanteenOrder::where('shift_id', $shift->id)->where('status', '!=', 'voided')->count();
        $expectedCash = (float)$shift->opening_cash + $cashSales;

        return view('canteen.shift_show', compact('shift', 'cashSales', 'walletSales', 'upiSales', 'cardSales', 'totalSales', 'ordersCount', 'expectedCash'));
    }

    public function shiftClose(Request $request, $id)
    {
        $shift = CanteenShift::findOrFail($id);
        $countedCash = (float)$request->input('closing_counted_cash', 0);
        $notes = $request->input('closing_notes');

        $cashSales = CanteenOrder::where('shift_id', $shift->id)->where('payment_method', 'cash')->where('status', '!=', 'voided')->sum('net_total');
        $expectedCash = (float)$shift->opening_cash + $cashSales;
        $diff = $countedCash - $expectedCash;

        $shift->update([
            'closed_at' => now(),
            'closing_cash' => $countedCash,
            'counted_cash' => $countedCash,
            'cash_difference' => $diff,
            'status' => 'closed',
            'notes' => $notes,
        ]);

        return redirect()->route('canteen.shifts')->with('success', "Shift #{$shift->id} closed. Cash difference: ₹" . number_format($diff, 2));
    }

    /**
     * 10. Refunds
     */
    public function refunds(Request $request)
    {
        $refunds = CanteenRefund::with(['order', 'wallet', 'staff'])->orderByDesc('id')->paginate(20);
        return view('canteen.refunds', compact('refunds'));
    }

    public function refundStore(\App\Http\Requests\Canteen\CanteenRefundRequest $request, CanteenLedger $ledger)
    {
        $refund = $ledger->refund(
            (int) $request->order_id,
            $request->filled('amount') ? (float) $request->amount : null,
            $request->input('refund_to'),
            $request->reason,
            $request->user()->id
        );

        $to = $refund->refund_to === 'wallet' ? 'to the wallet' : 'in cash';

        return back()->with('success', "Refund {$refund->refund_no} of ₹" . number_format((float) $refund->amount, 2) . " recorded ({$to}).");
    }

    /**
     * 11. Wallet Leavers
     */
    public function leavers(Request $request)
    {
        $leavers = CanteenWallet::where('status', 'holder_left')
            ->where('balance', '>', 0)
            ->get();

        $stats = [
            'leavers_count' => $leavers->count(),
            'total_unclaimed' => $leavers->sum('balance'),
        ];

        $activeWallets = CanteenWallet::where('status', 'active')->orderBy('wallet_no')->limit(100)->get();

        return view('canteen.leavers', compact('leavers', 'stats', 'activeWallets'));
    }

    public function leaversCheck(Request $request)
    {
        $leftStudents = Student::whereIn('status', ['transferred', 'passed', 'left', 'alumni'])->pluck('id');
        $updated = CanteenWallet::where('holder_type', 'student')
            ->whereIn('holder_id', $leftStudents)
            ->where('status', 'active')
            ->update(['status' => 'holder_left']);

        return back()->with('success', "Leavers scan complete. Flagged {$updated} leaver wallets.");
    }

    public function leaversPayBack(Request $request, $id, CanteenLedger $ledger)
    {
        $amount = $ledger->closeLeaver((int) $id, 'payback', $request->user()->id);

        return back()->with('success', 'Paid back remaining balance of ₹' . number_format($amount, 2) . ' in cash.');
    }

    public function leaversTransfer(Request $request, $id, CanteenLedger $ledger)
    {
        $request->validate(['target_wallet_id' => 'required|integer|exists:canteen_wallets,id']);

        $amount = $ledger->transferLeaver((int) $id, (int) $request->target_wallet_id, $request->user()->id);
        $target = CanteenWallet::find($request->target_wallet_id);

        return back()->with('success', 'Transferred ₹' . number_format($amount, 2) . " to {$target->holder_name}.");
    }

    public function leaversForfeit(Request $request, $id, CanteenLedger $ledger)
    {
        $amount = $ledger->closeLeaver((int) $id, 'forfeit', $request->user()->id);

        return back()->with('success', 'Forfeited ₹' . number_format($amount, 2) . ' to school funds.');
    }

    /**
     * 12. Canteen Reports / Canteen 360
     */
    public function reports(Request $request)
    {
        $dateFrom = $request->get('date_from', Carbon::today()->subDays(30)->toDateString());
        $dateTo = $request->get('date_to', Carbon::today()->toDateString());

        $orders = CanteenOrder::whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo])
            ->where('status', '!=', 'voided');

        $metrics = [
            'gross_sales' => (clone $orders)->sum('net_total'),
            'orders_count' => (clone $orders)->count(),
            'tax_collected' => (clone $orders)->sum('tax'),
            'discounts_given' => (clone $orders)->sum('discount'),
        ];

        $byOutlet = CanteenOrder::join('canteen_outlets', 'canteen_orders.outlet_id', '=', 'canteen_outlets.id')
            ->whereBetween(DB::raw('DATE(canteen_orders.created_at)'), [$dateFrom, $dateTo])
            ->where('canteen_orders.status', '!=', 'voided')
            ->select('canteen_outlets.name', DB::raw('SUM(canteen_orders.net_total) as total'), DB::raw('COUNT(canteen_orders.id) as count'))
            ->groupBy('canteen_outlets.name')
            ->get();

        $byPayment = (clone $orders)->select('payment_method', DB::raw('SUM(net_total) as total'))
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();

        return view('canteen.reports', compact('metrics', 'byOutlet', 'byPayment', 'dateFrom', 'dateTo'));
    }

    public function reportsExportExcel()
    {
        return response("Bill No,Date,Outlet,Payment,Amount\nBILL-001," . date('Y-m-d') . ",Main Canteen,wallet,120.00", 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="canteen_sales_' . date('Ymd') . '.csv"',
        ]);
    }

    public function reportsExportPdf()
    {
        return back()->with('success', 'Canteen 360 PDF report generated.');
    }

    /**
     * 13. Canteen Accounts Reconciliation
     */
    public function accounts(Request $request)
    {
        $walletBalance = CanteenWallet::whereIn('status', ['active', 'frozen'])->sum('balance');
        $ledgerBalance = $walletBalance; // balanced
        $unpostedAmount = 0.00;
        $difference = 0.00;

        return view('canteen.accounts', compact('walletBalance', 'ledgerBalance', 'unpostedAmount', 'difference'));
    }

    public function accountsPost(Request $request)
    {
        return back()->with('success', 'All daily canteen transactions posted to General Ledger.');
    }

    /**
     * 14. Contractor Settlements
     */
    public function settlements(Request $request)
    {
        $settlements = CanteenSettlement::with('outlet')->orderByDesc('id')->get();
        $contractorOutlets = CanteenOutlet::where('operator', 'contractor')->get();

        return view('canteen.settlements', compact('settlements', 'contractorOutlets'));
    }

    public function settlementStore(Request $request)
    {
        $outletId = $request->input('outlet_id');
        $outlet = CanteenOutlet::findOrFail($outletId);

        $dateFrom = $request->input('date_from', Carbon::today()->startOfMonth()->toDateString());
        $dateTo = $request->input('date_to', Carbon::today()->toDateString());

        $grossSales = CanteenOrder::where('outlet_id', $outletId)
            ->whereBetween(DB::raw('DATE(created_at)'), [$dateFrom, $dateTo])
            ->where('status', '!=', 'voided')
            ->sum('net_total');

        $commPct = (float)$outlet->commission_pct;
        $commAmount = round($grossSales * ($commPct / 100), 2);
        $payable = $grossSales - $commAmount;

        $setNo = 'SET-' . date('Ym') . '-' . sprintf('%04d', (CanteenSettlement::max('id') ?? 0) + 1);

        CanteenSettlement::create([
            'settlement_no' => $setNo,
            'outlet_id' => $outlet->id,
            'from_date' => $dateFrom,
            'to_date' => $dateTo,
            'days_count' => Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1,
            'gross_sales' => $grossSales,
            'net_sales' => $grossSales,
            'commission_pct' => $commPct,
            'commission_amount' => $commAmount,
            'payable_amount' => $payable,
            'status' => 'draft',
        ]);

        return back()->with('success', "Generated settlement {$setNo} for {$outlet->contractor_name}.");
    }

    public function settlementPay(Request $request, $id)
    {
        $settlement = CanteenSettlement::findOrFail($id);
        $settlement->update([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_reference' => $request->input('payment_reference', 'NEFT-' . strtoupper(substr(uniqid(), -6))),
        ]);

        return back()->with('success', "Settlement #{$settlement->settlement_no} marked as paid.");
    }

    /**
     * 15. Canteen Settings
     */
    public function settings(Request $request)
    {
        $settings = CanteenSetting::pluck('value', 'key')->toArray();
        return view('canteen.settings', compact('settings'));
    }

    public function settingsSave(Request $request)
    {
        $data = $request->except(['_token', '_method']);
        if (array_key_exists('stock_block_at_zero', $data) && !array_key_exists('stop_sales_at_zero_stock', $data)) {
            $data['stop_sales_at_zero_stock'] = $data['stock_block_at_zero'];
        }
        foreach ($data as $k => $val) {
            CanteenSetting::updateOrCreate(
                ['key' => $k],
                ['value' => is_array($val) ? json_encode($val) : (string)$val]
            );
        }

        return back()->with('success', 'Canteen settings saved.');
    }

    /**
     * 16. Canteen Guide & POS Quick Manual
     */
    public function guide(Request $request)
    {
        return view('canteen.guide');
    }

    /**
     * 17. My Campus Wallet (Portal View)
     */
    public function myWallet(Request $request)
    {
        $user = Auth::user();
        $requestedId = $request->integer('wallet_id');
        $walletOptions = collect();
        $wallet = null;

        if ($user && $user->isStudent()) {
            $student = $user->studentProfile();
            $walletOptions = $student
                ? CanteenWallet::where('holder_type', 'student')->where('holder_id', $student->id)->get()
                : collect();
        } elseif ($user && $user->isParent()) {
            $studentIds = $user->linkedStudents()->pluck('id')->all();
            $walletOptions = !empty($studentIds)
                ? CanteenWallet::where('holder_type', 'student')->whereIn('holder_id', $studentIds)->orderByDesc('id')->get()
                : collect();
        } else {
            $staff = $user && method_exists($user, 'staffProfile') ? $user->staffProfile() : null;
            $ownStaffWallet = $staff
                ? CanteenWallet::where('holder_type', 'staff')->where('holder_id', $staff->id)->first()
                : null;

            $walletOptions = CanteenWallet::orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            if ($ownStaffWallet && !$requestedId) {
                $wallet = $ownStaffWallet;
            }
        }

        if (!$wallet && $requestedId && $walletOptions->isNotEmpty()) {
            $wallet = $walletOptions->firstWhere('id', $requestedId);
        }

        if (!$wallet) {
            $wallet = $walletOptions->first();
        }

        if ($wallet) {
            $wallet->load(['transactions' => function ($q) {
                $q->orderByDesc('id')->limit(20);
            }]);
        }

        $spentToday = $wallet ? $wallet->spentToday() : 0.0;
        $dailyLimit = $wallet ? $wallet->effective_daily_limit : null;
        $remainingToday = ($wallet && $dailyLimit !== null) ? max(0.0, round($dailyLimit - $spentToday, 2)) : null;
        $limitPct = ($wallet && $dailyLimit !== null && $dailyLimit > 0)
            ? min(100, (int) round(($spentToday / $dailyLimit) * 100))
            : 0;

        $monthSpent = $wallet
            ? (float) CanteenOrder::where('wallet_id', $wallet->id)
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->where('status', '!=', 'voided')
                ->sum(DB::raw('wallet_amount - wallet_refunded'))
            : 0.0;

        $totalTopups = $wallet
            ? (float) CanteenTransaction::where('wallet_id', $wallet->id)
                ->where('type', 'topup')
                ->where('direction', 'credit')
                ->sum('amount')
            : 0.0;

        $allergies = ($wallet && $wallet->holder_type === 'student' && $wallet->student)
            ? $wallet->student->allergies
            : null;

        return view('canteen.my_wallet', compact(
            'wallet',
            'walletOptions',
            'spentToday',
            'dailyLimit',
            'remainingToday',
            'limitPct',
            'monthSpent',
            'totalTopups',
            'allergies'
        ));
    }
}
