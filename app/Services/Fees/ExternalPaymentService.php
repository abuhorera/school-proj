<?php

namespace App\Services\Fees;

use App\Models\FeeChallan;
use App\Models\FeePayment;
use App\Models\OnlinePayment;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns money that arrived outside the counter (online gateway, bank challan) into a
 * normal fee receipt through FeeCollectionService, so it gets a receipt number, lowers
 * the dues, and can be voided like any other payment.
 *
 * Posting is idempotent: the same payment can never create two receipts, because the
 * receipt carries a key derived from the payment (online-<id> / challan-<id>).
 */
class ExternalPaymentService
{
    public function __construct(private FeeCollectionService $collector)
    {
    }

    /**
     * Post a payment as a receipt.
     *
     * @param  array<int, float>|null  $lines  allocation_id => amount; defaults to what the payment was made for,
     *                                         else the student's oldest dues
     * @throws ValidationException when the money cannot be applied (e.g. the fee was already paid at the counter)
     */
    public function post(OnlinePayment|FeeChallan $source, ?int $userId = null, ?array $lines = null): FeePayment
    {
        $fresh = DB::transaction(function () use ($source) {
            $locked = $source::query()->lockForUpdate()->findOrFail($source->id);
            if ($locked->fee_payment_id && $payment = FeePayment::withVoided()->find($locked->fee_payment_id)) {
                if ($payment->isVoided()) {
                    throw ValidationException::withMessages(['payment' => "Linked receipt {$payment->invoice_no} was reverted. Link a replacement receipt or settle outside the system."]);
                }
                return $payment;
            }
            $this->assertPostable($locked);

            return $locked;
        });

        if ($fresh instanceof FeePayment) {
            return $fresh;
        }

        try {
            return $this->apply($fresh, $userId, $lines);
        } catch (ValidationException $e) {
            // Remember why, so the inbox can show it next to the payment.
            $fresh->forceFill(['post_error' => (string) collect($e->errors())->flatten()->first()])->save();

            throw $e;
        }
    }

    public function creditAsAdvance(OnlinePayment|FeeChallan $source, ?int $userId = null): FeePayment
    {
        $locked = DB::transaction(function () use ($source) {
            $row = $source::query()->lockForUpdate()->findOrFail($source->id);
            if ($row->fee_payment_id && $payment = FeePayment::withVoided()->find($row->fee_payment_id)) {
                if ($payment->isVoided()) {
                    throw ValidationException::withMessages(['payment' => "Linked receipt {$payment->invoice_no} was reverted. Link a replacement receipt or settle outside the system."]);
                }
                return $payment;
            }
            $this->assertPostable($row);

            return $row;
        });

        if ($locked instanceof FeePayment) {
            return $locked;
        }

        $source = $locked;
        $student = Student::findOrFail($source->student_id);
        $total = round((float) $source->amount, 2);
        $isOnline = $source instanceof OnlinePayment;

        $payment = $this->collector->collect($student, [], [
            'payment_date' => ($isOnline ? $source->payment_date : ($source->paid_date ?? now()))?->toDateTimeString(),
            'payment_mode' => $isOnline ? $this->onlineMode($source->payment_mode) : 'Bank Transfer',
            'transaction_id' => $isOnline ? $source->transaction_ref : ($source->bank_reference ?: $source->challan_no),
            'remarks' => $isOnline ? "Online payment {$source->order_id} credited as advance" : "Bank challan {$source->challan_no} credited as advance",
            'received_by' => $userId,
            'advance' => $total,
            'skip_shift' => true,
            'idempotency_key' => ($isOnline ? 'online-credit-' : 'challan-credit-') . $source->id,
            'fine_waiver_reason' => 'later',
        ]);

        $update = ['fee_payment_id' => $payment->id, 'post_error' => null];
        if (!$isOnline) {
            $update += ['status' => FeeChallan::PAID, 'paid_date' => $source->paid_date ?? now()->toDateString()];
        }
        $source->forceFill($update)->save();

        return $payment;
    }

    private function assertPostable(OnlinePayment|FeeChallan $source): void
    {
        if ($source->reconciled_at) {
            throw ValidationException::withMessages(['payment' => 'This payment was already settled outside the system.']);
        }
        if ($source instanceof OnlinePayment && $source->status !== 'Success') {
            throw ValidationException::withMessages(['payment' => 'Only successful gateway payments can be posted.']);
        }
        if ($source instanceof FeeChallan && $source->status === FeeChallan::CANCELLED) {
            throw ValidationException::withMessages(['payment' => 'A cancelled challan cannot be posted.']);
        }
    }

    private function apply(OnlinePayment|FeeChallan $source, ?int $userId, ?array $lines): FeePayment
    {
        $student = Student::findOrFail($source->student_id);
        $advance = 0.0;
        if ($lines === null) {
            $lines = $source->itemLines();
            if (!$lines) {
                // No stated items: oldest dues first; whatever is left over is kept as the student's fee credit.
                [$lines, $advance] = $this->splitDues($student, (float) $source->amount);
            }
        }
        $lines = array_map(fn ($amount) => ['amount' => (float) (is_array($amount) ? ($amount['amount'] ?? 0) : $amount), 'fine' => 0], $lines);

        $total = round(array_sum(array_column($lines, 'amount')) + $advance, 2);
        if (abs($total - (float) $source->amount) > 0.009) {
            $this->fail($source, sprintf('The fee items add up to ₹%s but ₹%s was received.', number_format($total, 2), number_format((float) $source->amount, 2)));
        }

        $isOnline = $source instanceof OnlinePayment;
        try {
            $payment = $this->collector->collect($student, $lines, [
                'payment_date' => ($isOnline ? $source->payment_date : ($source->paid_date ?? now()))?->toDateTimeString(),
                'payment_mode' => $isOnline ? $this->onlineMode($source->payment_mode) : 'Bank Transfer',
                'transaction_id' => $isOnline ? $source->transaction_ref : ($source->bank_reference ?: $source->challan_no),
                'remarks' => $isOnline ? "Online payment {$source->order_id} via {$source->gateway}" : "Bank challan {$source->challan_no}",
                'received_by' => $userId,
                'advance' => $advance,
                'skip_shift' => true, // not cash in anyone's drawer
                'idempotency_key' => ($isOnline ? 'online-' : 'challan-') . $source->id,
                // A late fine that builds up is collected later; it is never waived by a bank or gateway payment.
                'fine_waiver_reason' => 'later',
            ]);
        } catch (ValidationException $e) {
            $this->fail($source, collect($e->errors())->flatten()->first() ?: 'The payment could not be applied.');
        }

        $update = ['fee_payment_id' => $payment->id, 'post_error' => null];
        if (!$isOnline) {
            $update += ['status' => FeeChallan::PAID, 'paid_date' => $source->paid_date ?? now()->toDateString()];
        }
        $source->forceFill($update)->save();

        return $payment;
    }

    /**
     * Oldest-due-first split of an amount over the student's unpaid fee items; the rest is advance credit.
     *
     * @return array{0: array<int, float>, 1: float} [allocation_id => amount, leftover]
     */
    public function splitDues(Student $student, float $amount): array
    {
        $items = StudentFeeAllocation::with('feeMaster')->where('student_id', $student->id)
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)->get()
            ->sortBy(fn ($a) => [$a->feeMaster?->due_date ?? '9999-12-31', $a->id])->values();

        $left = round($amount, 2);
        $lines = [];
        foreach ($items as $a) {
            if ($left <= 0) {
                break;
            }
            $take = round(min($left, $a->balance), 2);
            if ($take > 0) {
                $lines[$a->id] = $take;
                $left = round($left - $take, 2);
            }
        }

        return [$lines, max(0.0, $left)];
    }

    /** Link a payment to a receipt that already exists (same student, same amount, not used twice). */
    public function linkReceipt(OnlinePayment|FeeChallan $source, string $invoiceNo): FeePayment
    {
        return DB::transaction(function () use ($source, $invoiceNo) {
            $source = $source::query()->lockForUpdate()->findOrFail($source->id);
            $this->assertPostable($source);
            if ($source->fee_payment_id) {
                throw ValidationException::withMessages(['invoice_no' => 'This payment already has a receipt linked.']);
            }

            $ref = trim($invoiceNo);
            $payment = FeePayment::where(fn ($q) => $q->where('invoice_no', $ref)->orWhere('manual_receipt_no', $ref))->first();
            if (!$payment) {
                throw ValidationException::withMessages(['invoice_no' => "No active receipt {$invoiceNo}."]);
            }
            if ((int) $payment->student_id !== (int) $source->student_id) {
                throw ValidationException::withMessages(['invoice_no' => 'That receipt belongs to a different student.']);
            }
            if (abs((float) $payment->amount_paid - (float) $source->amount) > 0.009) {
                throw ValidationException::withMessages(['invoice_no' => sprintf('That receipt is ₹%s but this payment is ₹%s.', number_format((float) $payment->amount_paid, 2), number_format((float) $source->amount, 2))]);
            }
            $used = OnlinePayment::where('fee_payment_id', $payment->id)->exists() || FeeChallan::where('fee_payment_id', $payment->id)->exists();
            if ($used) {
                throw ValidationException::withMessages(['invoice_no' => 'That receipt is already linked to another payment.']);
            }

            $source->forceFill(['fee_payment_id' => $payment->id, 'post_error' => null])->save();

            return $payment;
        });
    }

    /** The money was dealt with some other way (refunded, entered by hand). Needs a written reason. */
    public function settleOutside(OnlinePayment|FeeChallan $source, string $note, ?int $userId): void
    {
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw ValidationException::withMessages(['note' => 'Write what happened to this money (at least a few words).']);
        }
        DB::transaction(function () use ($source, $note, $userId) {
            $source = $source::query()->lockForUpdate()->findOrFail($source->id);
            $this->assertPostable($source);
            if ($source->fee_payment_id) {
                throw ValidationException::withMessages(['note' => 'This payment already has a receipt.']);
            }
            $source->forceFill(['reconciled_at' => now(), 'reconciled_by' => $userId, 'reconciled_note' => $note, 'post_error' => null])->save();
        });
    }

    public function onlineMode(?string $mode): string
    {
        $m = strtolower((string) $mode);

        return match (true) {
            str_contains($m, 'card') => 'Card / POS',
            str_contains($m, 'upi') || str_contains($m, 'pay') || str_contains($m, 'qr') => 'QR / UPI',
            str_contains($m, 'net') || str_contains($m, 'bank') || str_contains($m, 'neft') => 'Bank Transfer',
            default => 'Other',
        };
    }

    private function fail(OnlinePayment|FeeChallan $source, string $message): never
    {
        throw ValidationException::withMessages(['payment' => $message]);
    }
}
