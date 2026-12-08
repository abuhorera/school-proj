<?php

namespace App\Http\Controllers;

use App\Models\OnlinePayment;
use App\Models\Student;
use App\Services\Fees\ExternalPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Receives Razorpay webhooks. Only a request signed with the school's webhook secret is
 * believed; an unsigned or wrongly signed one is refused and not stored. Every signed
 * event is stored once (event id) so a retry by the gateway never repeats anything.
 */
class GatewayWebhookController extends Controller
{
    public function razorpay(Request $request, ExternalPaymentService $external)
    {
        $secret = config('fees.gateway.webhook_secret');
        if (!$secret) {
            return response()->json(['error' => 'Webhook is not configured.'], 503);
        }

        $body = $request->getContent();
        if (!hash_equals(hash_hmac('sha256', $body, $secret), (string) $request->header('X-Razorpay-Signature'))) {
            return response()->json(['error' => 'Bad signature.'], 400);
        }

        $payload = json_decode($body, true);
        if (!is_array($payload)) {
            return response()->json(['error' => 'Bad payload.'], 400);
        }

        $eventId = (string) ($request->header('X-Razorpay-Event-Id') ?: sha1($body));
        $event = (string) ($payload['event'] ?? '');

        try {
            DB::table('gateway_events')->insert([
                'gateway' => 'razorpay', 'event_id' => $eventId, 'event' => $event, 'signature_valid' => true,
                'payload' => $body, 'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            return response()->json(['status' => 'duplicate']); // already handled
        }

        $result = match ($event) {
            'payment.captured' => $this->captured($payload['payload']['payment']['entity'] ?? [], $external),
            'payment.failed' => $this->failed($payload['payload']['payment']['entity'] ?? []),
            default => 'ignored',
        };

        DB::table('gateway_events')->where('gateway', 'razorpay')->where('event_id', $eventId)->update(['result' => mb_substr($result, 0, 255), 'updated_at' => now()]);

        return response()->json(['status' => 'ok']);
    }

    private function captured(array $p, ExternalPaymentService $external): string
    {
        $paymentId = (string) ($p['id'] ?? '');
        if ($paymentId === '') {
            return 'unmatched: no payment id';
        }
        $rupees = round(((int) ($p['amount'] ?? 0)) / 100, 2);
        $orderId = (string) ($p['order_id'] ?? '') ?: 'RZP-' . $paymentId;

        $op = DB::transaction(function () use ($paymentId, $orderId, $rupees, $p) {
            $op = OnlinePayment::where('transaction_ref', $paymentId)->lockForUpdate()->first()
                ?? OnlinePayment::where('order_id', $orderId)->lockForUpdate()->first();

            if ($op) {
                if (abs((float) $op->amount - $rupees) > 0.009) {
                    return ['mismatch' => $op];
                }
                if ($op->status !== 'Success') {
                    $op->forceFill(['status' => 'Success', 'transaction_ref' => $op->transaction_ref ?: $paymentId])->save();
                }
                return ['op' => $op];
            }

            $notes = (array) ($p['notes'] ?? []);
            $student = !empty($notes['admission_no']) ? Student::where('admission_no', $notes['admission_no'])->first() : null;
            if (!$student) {
                return ['unmatched' => true];
            }
            $op = OnlinePayment::create([
                'school_id' => $student->school_id ?? 1, 'student_id' => $student->id, 'order_id' => $orderId, 'transaction_ref' => $paymentId,
                'amount' => $rupees, 'gateway' => 'Razorpay', 'payment_mode' => ucfirst((string) ($p['method'] ?? 'online')),
                'status' => 'Success', 'payment_date' => now(),
            ]);
            return ['op' => $op];
        });

        if (!empty($op['unmatched'])) {
            return 'unmatched: payment ' . $paymentId . ' (Rs. ' . number_format($rupees, 2) . ') has no known student; record it by hand';
        }
        if (!empty($op['mismatch'])) {
            return "received but amount differs (order Rs. {$op['mismatch']->amount}, paid Rs. " . number_format($rupees, 2) . '); needs a person';
        }
        $op = $op['op'];

        if (!config('fees.gateway.auto_post') || !$op->needsPosting()) {
            return $op->fee_payment_id ? 'already posted' : 'received; waiting for a person to post it';
        }

        try {
            $receipt = $external->post($op);

            return 'posted as receipt ' . $receipt->invoice_no;
        } catch (ValidationException $e) {
            return 'received; could not post: ' . collect($e->errors())->flatten()->first();
        }
    }

    private function failed(array $p): string
    {
        $op = OnlinePayment::where('transaction_ref', $p['id'] ?? '-')->orWhere('order_id', $p['order_id'] ?? '-')->first();
        if ($op && $op->status !== 'Success') {
            $op->forceFill(['status' => 'Failed'])->save();

            return 'marked failed';
        }

        return 'ignored';
    }
}
