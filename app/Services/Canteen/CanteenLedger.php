<?php

namespace App\Services\Canteen;

use App\Models\CanteenOrder;
use App\Models\CanteenOrderItem;
use App\Models\CanteenProduct;
use App\Models\CanteenRefund;
use App\Models\CanteenSetting;
use App\Models\CanteenShift;
use App\Models\CanteenTopup;
use App\Models\CanteenTransaction;
use App\Models\CanteenWallet;
use App\Models\Student;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Every movement of canteen money — sales, voids, refunds, top-ups, adjustments
 * and leaver payouts — goes through here.
 *
 * Rules that hold for all of them:
 *  - one database transaction per operation, with the wallet / order / product
 *    rows locked, so concurrent requests cannot overdraw or double-refund;
 *  - a rejected operation throws (never returns) so the transaction rolls back
 *    and nothing — stock included — is half-written;
 *  - every wallet change writes a ledger row with the balance before and after.
 */
class CanteenLedger
{
    public const TENDERS = ['wallet', 'cash', 'upi', 'card'];

    public const TOPUP_METHODS = ['cash', 'upi', 'card', 'netbanking', 'bank', 'online', 'cheque'];

    // ------------------------------------------------------------------ sale

    /**
     * @param  array{
     *   lines: array<int, array{product_id?: int, id?: int, qty?: int}>,
     *   payments?: array<int, array{tender?: string, method?: string, amount?: float|string, reference?: string|null}>,
     *   payment_method?: string|null,
     *   discount?: float|string|null,
     *   discount_reason?: string|null,
     *   buyer?: array|null,
     *   wallet_id?: int|null,
     *   client_uuid?: string|null,
     *   pin?: string|null,
     * }  $in
     * @return array{order: CanteenOrder, wallet: ?CanteenWallet, stock: array<int, int>, replayed: bool}
     */
    public function sale(array $in, ?int $userId): array
    {
        $uuid = ($in['client_uuid'] ?? null) ?: null;
        if ($uuid && ($existing = CanteenOrder::where('client_uuid', $uuid)->first())) {
            return $this->replay($existing);
        }

        $lines = $this->normaliseLines($in['lines'] ?? []);
        $discount = round((float) ($in['discount'] ?? 0), 2);
        $discountReason = trim((string) ($in['discount_reason'] ?? '')) ?: null;
        if ($discount < 0) {
            $this->fail('discount', 'The discount cannot be negative.');
        }
        if ($discount > 0 && mb_strlen((string) $discountReason) < 3) {
            $this->fail('discount_reason', 'Write why the discount is given.');
        }

        try {
            return DB::transaction(function () use ($in, $lines, $discount, $discountReason, $userId, $uuid) {
                // Lock every product on the bill, then price the bill from the database.
                $products = CanteenProduct::whereIn('id', array_keys($lines))->lockForUpdate()->get()->keyBy('id');
                $stopAtZero = $this->setting('stop_sales_at_zero_stock', '1') === '1';

                $subtotal = 0.0;
                foreach ($lines as $productId => $qty) {
                    $p = $products[$productId] ?? null;
                    if (!$p) {
                        $this->fail('lines', "Item #{$productId} is not on the menu.");
                    }
                    if (!$p->is_available) {
                        $this->fail('lines', "{$p->name} is not on sale.");
                    }
                    if ($p->is_sold_out) {
                        $this->fail('lines', "{$p->name} is sold out.");
                    }
                    if ($p->track_stock && $stopAtZero && (int) $p->stock_qty < $qty) {
                        $this->fail('lines', "Only {$p->stock_qty} {$p->name} left.");
                    }
                    $subtotal += round((float) $p->price * $qty, 2);
                }
                $subtotal = round($subtotal, 2);

                if ($discount > $subtotal) {
                    $this->fail('discount', 'The discount is more than the bill.');
                }
                $maxPct = (float) $this->setting('max_discount_pct', '100');
                if ($discount > 0 && $subtotal > 0 && ($discount / $subtotal * 100) > $maxPct + 0.0001) {
                    $this->fail('discount', "Discounts above {$maxPct}% of the bill are not allowed.");
                }
                $total = round($subtotal - $discount, 2);

                $tenders = $this->normaliseTenders($in, $total);

                // Wallet: found and locked inside the transaction.
                $wallet = $this->resolveWallet($in);
                if ($wallet) {
                    $wallet = CanteenWallet::lockForUpdate()->find($wallet->id);
                }
                if ($tenders['wallet'] > 0) {
                    $this->assertWalletCanPay($wallet, $tenders['wallet'], $in['pin'] ?? null);
                }

                $shift = $this->openShift($userId, isset($in['shift_id']) ? (int) $in['shift_id'] : null);
                $methods = array_keys(array_filter($tenders, fn ($v) => $v > 0));

                $order = CanteenOrder::create([
                    'order_no' => 'BILL-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                    'client_uuid' => $uuid,
                    'shift_id' => $shift?->id,
                    'outlet_id' => $shift?->outlet_id ?? 1,
                    'counter_id' => $shift?->counter_id ?? 1,
                    'cashier_id' => $userId,
                    'wallet_id' => $wallet?->id,
                    'payment_method' => count($methods) === 1 ? $methods[0] : 'split',
                    'wallet_amount' => $tenders['wallet'],
                    'cash_amount' => $tenders['cash'],
                    'upi_amount' => $tenders['upi'],
                    'card_amount' => $tenders['card'],
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'discount_reason' => $discountReason,
                    'tax' => round($total * 0.05, 2), // BUGFIX_PLAN C8 (tax per product) still open
                    'net_total' => $total,
                    'status' => CanteenOrder::STATUS_COMPLETED,
                ]);

                $stock = [];
                foreach ($lines as $productId => $qty) {
                    $p = $products[$productId];
                    CanteenOrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $p->id,
                        'product_name' => $p->name,
                        'unit_price' => (float) $p->price,
                        'qty' => $qty,
                        'total' => round((float) $p->price * $qty, 2),
                        'cost_price' => (float) ($p->cost_price ?? 0),
                    ]);
                    if ($p->track_stock) {
                        $p->decrement('stock_qty', $qty);
                        $stock[$p->id] = (int) $p->stock_qty;
                    }
                }

                if ($tenders['wallet'] > 0) {
                    $this->move($wallet, 'debit', $tenders['wallet'], [
                        'type' => 'purchase', 'order_id' => $order->id, 'method' => 'wallet',
                        'description' => "Canteen POS bill #{$order->order_no}", 'reference_no' => $order->order_no,
                        'created_by' => $userId,
                    ]);
                    $wallet->update(['last_used_at' => now()]);
                }

                return ['order' => $order, 'wallet' => $wallet, 'stock' => $stock, 'replayed' => false];
            });
        } catch (QueryException $e) {
            // Two requests with the same sale reference raced; the other one won.
            if ($uuid && ($existing = CanteenOrder::where('client_uuid', $uuid)->first())) {
                return $this->replay($existing);
            }
            throw $e;
        }
    }

    // ------------------------------------------------------------------ void

    /**
     * Cancels a bill: stock comes back, and whatever the wallet paid (less anything
     * already refunded to it) goes back to the wallet. Cash/UPI/card parts are
     * returned by the cashier; the amount is reported back.
     *
     * @return array{order: CanteenOrder, stock: array<int, int>, wallet_credit: float, cash_back: float}
     */
    public function void(int $orderId, string $reason, ?int $userId): array
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            $this->fail('reason', 'Write why the bill is voided.');
        }

        return DB::transaction(function () use ($orderId, $reason, $userId) {
            $order = CanteenOrder::with('items')->lockForUpdate()->findOrFail($orderId);
            if (!in_array($order->status, CanteenOrder::OPEN_STATUSES, true)) {
                $this->fail('order', "Bill {$order->order_no} is already {$order->status}.");
            }

            $walletCredit = $order->walletRefundable();
            $outstanding = $order->refundable();
            $cashBack = round($outstanding - $walletCredit, 2);

            if ($walletCredit > 0) {
                $wallet = CanteenWallet::lockForUpdate()->find($order->wallet_id);
                if ($wallet) {
                    $this->move($wallet, 'credit', $walletCredit, [
                        'type' => 'refund', 'order_id' => $order->id, 'method' => 'wallet',
                        'description' => "Void bill #{$order->order_no}: {$reason}", 'reference_no' => 'VOID-' . $order->order_no,
                        'created_by' => $userId,
                    ]);
                }
            }

            $stock = [];
            $products = CanteenProduct::whereIn('id', $order->items->pluck('product_id')->filter())->lockForUpdate()->get()->keyBy('id');
            foreach ($order->items as $item) {
                $p = $products[$item->product_id] ?? null;
                if ($p && $p->track_stock) {
                    $p->increment('stock_qty', $item->qty);
                    $stock[$p->id] = (int) $p->stock_qty;
                }
            }

            $order->update([
                'status' => CanteenOrder::STATUS_VOIDED,
                'void_reason' => $reason,
                'voided_at' => now(),
                'voided_by' => $userId,
                'wallet_refunded' => round((float) $order->wallet_refunded + $walletCredit, 2),
                'refunded_amount' => (float) $order->net_total,
            ]);

            return ['order' => $order, 'stock' => $stock, 'wallet_credit' => $walletCredit, 'cash_back' => max(0.0, $cashBack)];
        });
    }

    // ---------------------------------------------------------------- refund

    /** Refunds (part of) a bill to the wallet or in cash, never more than was paid. */
    public function refund(int $orderId, ?float $amount, ?string $refundTo, string $reason, ?int $userId): CanteenRefund
    {
        $reason = trim($reason);
        if (mb_strlen($reason) < 3) {
            $this->fail('reason', 'Write why the money is refunded.');
        }
        if ($refundTo !== null && !in_array($refundTo, ['wallet', 'cash'], true)) {
            $this->fail('refund_to', 'Refund to the wallet or in cash.');
        }

        return DB::transaction(function () use ($orderId, $amount, $refundTo, $reason, $userId) {
            $order = CanteenOrder::lockForUpdate()->findOrFail($orderId);
            if (!in_array($order->status, CanteenOrder::OPEN_STATUSES, true)) {
                $this->fail('order_id', "Bill {$order->order_no} is {$order->status}; it cannot be refunded.");
            }

            $refundable = $order->refundable();
            $amount = $amount === null || $amount <= 0 ? $refundable : round($amount, 2);
            if ($amount <= 0) {
                $this->fail('amount', 'Nothing left to refund on this bill.');
            }
            if ($amount - $refundable > 0.009) {
                $this->fail('amount', sprintf('Only ₹%s can still be refunded on this bill.', number_format($refundable, 2)));
            }

            $refundTo ??= $order->walletRefundable() > 0 ? 'wallet' : 'cash';
            if ($refundTo === 'wallet') {
                if (!$order->wallet_id) {
                    $this->fail('refund_to', 'This bill was not paid from a wallet; refund it in cash.');
                }
                if ($amount - $order->walletRefundable() > 0.009) {
                    $this->fail('amount', sprintf('Only ₹%s was paid from the wallet and can go back to it.', number_format($order->walletRefundable(), 2)));
                }
            }

            $refund = CanteenRefund::create([
                'refund_no' => 'RF-' . date('Y') . '-' . strtoupper(Str::random(6)),
                'order_id' => $order->id,
                'wallet_id' => $refundTo === 'wallet' ? $order->wallet_id : null,
                'amount' => $amount,
                'refund_to' => $refundTo,
                'reason' => $reason,
                'approved_by' => $userId,
                'status' => 'refunded',
            ]);

            if ($refundTo === 'wallet') {
                $wallet = CanteenWallet::lockForUpdate()->findOrFail($order->wallet_id);
                $this->move($wallet, 'credit', $amount, [
                    'type' => 'refund', 'order_id' => $order->id, 'method' => 'wallet',
                    'description' => "Refund {$refund->refund_no}: {$reason}", 'reference_no' => $refund->refund_no,
                    'created_by' => $userId,
                ]);
            }

            $order->refunded_amount = round((float) $order->refunded_amount + $amount, 2);
            if ($refundTo === 'wallet') {
                $order->wallet_refunded = round((float) $order->wallet_refunded + $amount, 2);
            }
            $order->status = $order->refundable() <= 0 ? CanteenOrder::STATUS_REFUNDED : CanteenOrder::STATUS_PARTIALLY_REFUNDED;
            $order->save();

            return $refund;
        });
    }

    // ------------------------------------------------------- top-up / adjust

    /** @return array{topup: CanteenTopup, wallet: CanteenWallet} */
    public function topup(int $walletId, float $amount, string $method, ?string $reference, ?string $notes, ?int $userId): array
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            $this->fail('amount', 'Enter an amount greater than zero.');
        }
        if (!in_array($method, self::TOPUP_METHODS, true)) {
            $this->fail('payment_method', 'Unknown payment method.');
        }

        return DB::transaction(function () use ($walletId, $amount, $method, $reference, $notes, $userId) {
            $wallet = CanteenWallet::lockForUpdate()->findOrFail($walletId);
            if ($wallet->status !== 'active') {
                $this->fail('wallet_id', "This wallet is {$wallet->status}; it cannot be topped up.");
            }

            $shift = $this->openShift($userId);
            $topup = CanteenTopup::create([
                'wallet_id' => $wallet->id,
                'topup_no' => 'TOP-' . date('Ymd') . '-' . strtoupper(Str::random(6)),
                'amount' => $amount,
                'method' => $method,
                'gateway_ref' => $reference,
                'status' => 'success',
                'cashier_id' => $userId,
                'shift_id' => $shift?->id,
                'notes' => $notes,
            ]);

            $this->move($wallet, 'credit', $amount, [
                'type' => 'topup', 'method' => $method,
                'description' => 'Wallet top-up (' . $method . ')', 'reference_no' => $topup->topup_no,
                'created_by' => $userId,
            ]);

            return ['topup' => $topup, 'wallet' => $wallet];
        });
    }

    /**
     * Confirms a pending parent/online canteen top-up request and credits the wallet once.
     */
    public function confirmPendingTopup(int $topupId, ?int $userId, ?string $reference = null): array
    {
        return DB::transaction(function () use ($topupId, $userId, $reference) {
            $topup = CanteenTopup::lockForUpdate()->findOrFail($topupId);
            if ($topup->status !== 'pending') {
                $this->fail('topup', "Top-up {$topup->topup_no} is already {$topup->status}.");
            }

            $wallet = CanteenWallet::lockForUpdate()->findOrFail($topup->wallet_id);
            if ($wallet->status !== 'active') {
                $this->fail('wallet_id', "This wallet is {$wallet->status}; it cannot be credited.");
            }

            $shift = $this->openShift($userId);
            $topup->update([
                'status' => 'success',
                'cashier_id' => $userId,
                'shift_id' => $shift?->id,
                'gateway_ref' => $reference ?: $topup->gateway_ref,
            ]);

            $this->move($wallet, 'credit', (float) $topup->amount, [
                'type' => 'topup',
                'method' => $topup->method,
                'description' => 'Confirmed parent top-up (' . $topup->method . ')',
                'reference_no' => $topup->topup_no,
                'created_by' => $userId,
            ]);

            return ['topup' => $topup->fresh(), 'wallet' => $wallet->fresh()];
        });
    }

    /**
     * Marks a pending canteen top-up request as failed/rejected without crediting the wallet.
     */
    public function rejectPendingTopup(int $topupId, ?int $userId, ?string $reason = null): CanteenTopup
    {
        return DB::transaction(function () use ($topupId, $userId, $reason) {
            $topup = CanteenTopup::lockForUpdate()->findOrFail($topupId);
            if ($topup->status !== 'pending') {
                $this->fail('topup', "Top-up {$topup->topup_no} is already {$topup->status}.");
            }

            $note = trim((string) ($topup->notes ?? ''));
            if ($reason) {
                $note = trim($note . ' [Rejected: ' . trim($reason) . ']');
            }

            $topup->update([
                'status' => 'failed',
                'cashier_id' => $userId,
                'notes' => $note ?: 'Rejected by cashier/admin',
            ]);

            return $topup->fresh();
        });
    }

    public function adjust(int $walletId, string $direction, float $amount, string $reason, ?int $userId): CanteenWallet
    {
        $amount = round($amount, 2);
        $reason = trim($reason);
        if (!in_array($direction, ['credit', 'debit'], true)) {
            $this->fail('direction', 'Choose credit or debit.');
        }
        if ($amount <= 0) {
            $this->fail('amount', 'Amount must be greater than zero.');
        }
        if (mb_strlen($reason) < 3) {
            $this->fail('reason', 'Write why the balance is adjusted.');
        }

        return DB::transaction(function () use ($walletId, $direction, $amount, $reason, $userId) {
            $wallet = CanteenWallet::lockForUpdate()->findOrFail($walletId);
            if ($direction === 'debit' && (float) $wallet->balance < $amount) {
                $this->fail('amount', sprintf('The wallet only has ₹%s.', number_format((float) $wallet->balance, 2)));
            }

            $this->move($wallet, $direction, $amount, [
                'type' => 'adjustment', 'method' => 'adjustment',
                'description' => "Adjustment ({$direction}): {$reason}", 'reference_no' => 'ADJ-' . strtoupper(Str::random(6)),
                'created_by' => $userId,
            ]);

            return $wallet;
        });
    }

    // ---------------------------------------------------------------- leavers

    /** Pays a leaver's balance back in cash, or forfeits it to the school. Returns the amount. */
    public function closeLeaver(int $walletId, string $how, ?int $userId): float
    {
        return DB::transaction(function () use ($walletId, $how, $userId) {
            $wallet = CanteenWallet::lockForUpdate()->findOrFail($walletId);
            $balance = $this->assertLeaverWithBalance($wallet);

            $this->move($wallet, 'debit', $balance, $how === 'forfeit'
                ? ['type' => 'adjustment', 'method' => 'forfeit', 'description' => 'Unclaimed balance forfeited to School General Fund', 'reference_no' => 'FORFEIT-' . date('Ymd'), 'created_by' => $userId]
                : ['type' => 'adjustment', 'method' => 'cash', 'description' => 'Cash refund of remaining balance to leaver', 'reference_no' => 'LEAVE-REF-' . date('Ymd'), 'created_by' => $userId]);
            $wallet->update(['status' => 'closed']);

            return $balance;
        });
    }

    /** Moves a leaver's balance to another (active) wallet. Returns the amount. */
    public function transferLeaver(int $fromId, int $toId, ?int $userId): float
    {
        if ($fromId === $toId) {
            $this->fail('target_wallet_id', 'Choose a different wallet to receive the balance.');
        }

        return DB::transaction(function () use ($fromId, $toId, $userId) {
            // Lock in id order so two opposite transfers cannot deadlock.
            $locked = CanteenWallet::whereIn('id', [$fromId, $toId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $from = $locked[$fromId] ?? abort(404);
            $to = $locked[$toId] ?? $this->fail('target_wallet_id', 'Receiving wallet not found.');

            $balance = $this->assertLeaverWithBalance($from);
            if ($to->status !== 'active') {
                $this->fail('target_wallet_id', "The receiving wallet is {$to->status}.");
            }

            $this->move($from, 'debit', $balance, [
                'type' => 'adjustment', 'method' => 'transfer',
                'description' => "Transferred balance to wallet #{$to->wallet_no}", 'created_by' => $userId,
            ]);
            $this->move($to, 'credit', $balance, [
                'type' => 'adjustment', 'method' => 'transfer',
                'description' => "Received balance transfer from leaver wallet #{$from->wallet_no}", 'created_by' => $userId,
            ]);
            $from->update(['status' => 'closed']);

            return $balance;
        });
    }

    // ---------------------------------------------------------------- helpers

    /** Changes a LOCKED wallet's balance and writes the ledger row. */
    private function move(CanteenWallet $wallet, string $direction, float $amount, array $meta): CanteenTransaction
    {
        $before = (float) $wallet->balance;
        $after = round($direction === 'credit' ? $before + $amount : $before - $amount, 2);

        $wallet->balance = $after;
        $wallet->save();

        return CanteenTransaction::create(array_merge([
            'txn_no' => 'TXN-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
            'wallet_id' => $wallet->id,
            'direction' => $direction,
            'amount' => $amount,
            'balance_before' => $before,
            'balance_after' => $after,
        ], $meta));
    }

    /** @return array<int, int> product_id => qty */
    private function normaliseLines(array $lines): array
    {
        $clean = [];
        foreach ($lines as $line) {
            $id = (int) ($line['product_id'] ?? $line['id'] ?? 0);
            $qty = $line['qty'] ?? 1;
            if ($id <= 0) {
                $this->fail('lines', 'An item on the bill has no product.');
            }
            if (!is_numeric($qty) || (int) $qty != $qty || (int) $qty < 1 || (int) $qty > 50) {
                $this->fail('lines', 'Quantities must be whole numbers from 1 to 50.');
            }
            $clean[$id] = ($clean[$id] ?? 0) + (int) $qty;
            if ($clean[$id] > 50) {
                $this->fail('lines', 'At most 50 of one item per bill.');
            }
        }
        if (!$clean) {
            $this->fail('lines', 'The cart is empty.');
        }

        return $clean;
    }

    /** @return array{wallet: float, cash: float, upi: float, card: float} */
    private function normaliseTenders(array $in, float $total): array
    {
        $tenders = array_fill_keys(self::TENDERS, 0.0);
        $payments = $in['payments'] ?? [];

        if (empty($payments)) {
            $method = $in['payment_method'] ?? 'cash';
            $payments = [['tender' => $method, 'amount' => $total]];
        }

        foreach ($payments as $p) {
            $tender = $p['tender'] ?? $p['method'] ?? null;
            $amount = round((float) ($p['amount'] ?? 0), 2);
            if (!in_array($tender, self::TENDERS, true)) {
                $this->fail('payments', 'Unknown way of paying: ' . ($tender ?: 'none') . '.');
            }
            if ($amount < 0) {
                $this->fail('payments', 'Payment amounts cannot be negative.');
            }
            $tenders[$tender] = round($tenders[$tender] + $amount, 2);
        }

        $paid = round(array_sum($tenders), 2);
        if (abs($paid - $total) >= 0.01) {
            $this->fail('payments', sprintf('The payments add up to ₹%s but the bill is ₹%s.', number_format($paid, 2), number_format($total, 2)));
        }
        if ($tenders['cash'] > 0 && $this->setting('enable_cash_at_pos', '1') !== '1') {
            $this->fail('payments', 'Cash is not accepted at the canteen counter.');
        }

        return $tenders;
    }

    private function resolveWallet(array $in): ?CanteenWallet
    {
        if (!empty($in['wallet_id'])) {
            return CanteenWallet::find($in['wallet_id']);
        }

        $buyer = $in['buyer'] ?? [];
        if (!empty($buyer['scan'])) {
            $scan = trim((string) $buyer['scan']);
            $wallet = CanteenWallet::where('card_uid', $scan)->orWhere('wallet_no', $scan)->first();
            if (!$wallet && ($student = Student::where('admission_no', $scan)->first())) {
                $wallet = CanteenWallet::where('holder_type', 'student')->where('holder_id', $student->id)->first();
            }

            return $wallet;
        }

        if (!empty($buyer['type']) && $buyer['type'] !== 'walk_in' && !empty($buyer['id'])) {
            return CanteenWallet::where('holder_type', $buyer['type'])->where('holder_id', $buyer['id'])->first();
        }

        return null;
    }

    private function assertWalletCanPay(?CanteenWallet $wallet, float $amount, ?string $pin): void
    {
        if (!$wallet) {
            $this->fail('payments', 'Scan the ID card to charge a wallet.');
        }
        if ($wallet->status !== 'active') {
            $why = $wallet->status === 'frozen' ? ('Wallet is frozen' . ($wallet->frozen_reason ? ": {$wallet->frozen_reason}" : '.')) : "Wallet is {$wallet->status}.";
            $this->fail('payments', $why);
        }
        if ((float) $wallet->balance + 0.0001 < $amount && $this->setting('allow_overdraft', '0') !== '1') {
            $this->fail('payments', sprintf('Not enough in the wallet: it has ₹%s.', number_format((float) $wallet->balance, 2)));
        }
        if ($wallet->parent_txn_limit !== null && $amount - (float) $wallet->parent_txn_limit > 0.009) {
            $this->fail('payments', sprintf('Above the ₹%s per-bill limit set for this wallet.', number_format((float) $wallet->parent_txn_limit, 2)));
        }
        if (($limit = $wallet->effective_daily_limit) !== null) {
            $left = round($limit - $wallet->spentToday(), 2);
            if ($amount - $left > 0.009) {
                $this->fail('payments', sprintf('Daily limit reached: ₹%s left today.', number_format(max(0, $left), 2)));
            }
        }
        if ($wallet->needsPin($amount) && !$wallet->checkPin($pin)) {
            $this->fail('pin', $pin ? 'Wrong PIN.' : 'This wallet needs its PIN.');
        }
    }

    private function assertLeaverWithBalance(CanteenWallet $wallet): float
    {
        if ($wallet->status !== 'holder_left') {
            $this->fail('wallet', 'Only wallets of students or staff who have left can be paid out here.');
        }
        $balance = round((float) $wallet->balance, 2);
        if ($balance <= 0) {
            $this->fail('wallet', 'This wallet has no balance left.');
        }

        return $balance;
    }

    /** The specified open canteen shift if still open, else this cashier's / latest open one. */
    private function openShift(?int $userId, ?int $shiftId = null): ?CanteenShift
    {
        if ($shiftId) {
            $requested = CanteenShift::where('id', $shiftId)->where('status', 'open')->first();
            if ($requested) {
                return $requested;
            }
        }

        return CanteenShift::where('status', 'open')
            ->orderByRaw('CASE WHEN staff_id = ? THEN 0 ELSE 1 END', [$userId ?? 0])
            ->latest('id')
            ->first();
    }

    /** @return array{order: CanteenOrder, wallet: ?CanteenWallet, stock: array<int, int>, replayed: bool} */
    private function replay(CanteenOrder $order): array
    {
        $order->loadMissing('items');
        $stock = CanteenProduct::whereIn('id', $order->items->pluck('product_id')->filter())
            ->where('track_stock', true)->pluck('stock_qty', 'id')->map(fn ($v) => (int) $v)->all();

        return ['order' => $order, 'wallet' => $order->wallet_id ? CanteenWallet::find($order->wallet_id) : null, 'stock' => $stock, 'replayed' => true];
    }

    private function setting(string $key, string $default): string
    {
        return (string) CanteenSetting::get($key, $default);
    }

    /** @return never */
    private function fail(string $field, string $message)
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
