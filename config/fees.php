<?php

return [

    /*
    | Receipt numbers are generated as {prefix}-{year}-{sequence}, e.g.
    | YIS-2026-000042. The sequence is gap-free and per year.
    */
    'receipt_prefix' => env('FEE_RECEIPT_PREFIX', 'YIS'),

    'receipt_pad' => 6,

    /*
    | Payment modes accepted at the counter, mapped to the cashier-shift
    | column they count towards.
    */
    'payment_modes' => [
        'Cash' => 'expected_cash',
        'Card / POS' => 'expected_card',
        'QR / UPI' => 'expected_upi',
        'Bank Transfer' => 'expected_bank',
        'Cheque' => 'expected_cheque',
        'Other' => 'expected_other',
    ],

    /*
    | Late fines. When on, overdue heads accrue fines from the active rules in
    | "Late Fine Rules" (fee_fine_rules). A head with its own fine_amount on the
    | fee master uses that one-time fine instead of the school-wide rules.
    */
    'late_fines_enabled' => (bool) env('FEE_LATE_FINES', true),

    /*
    | When several fine rules apply at the same level (e.g. two school-wide
    | rules), add them up ("sum") or take the highest ("max"). A rule for a
    | fee head always beats group rules, and group rules beat school rules.
    */
    'fine_combine' => env('FEE_FINE_COMBINE', 'sum'),

    /*
    | How one payment is spread over a fee head that owes both a fee and a late fine.
    |  'fee_first'  - clear the fee, then the fine. A fee head stops accruing a daily
    |                 fine once its balance reaches zero, so this stops the meter.
    |  'fine_first' - clear the fine, then the fee (conventional charges-before-principal).
    | Used by the counter's lump-sum allocator; FeeCredit and the gateway split only ever
    | touch the fee, so they are unaffected.
    */
    'waterfall' => env('FEE_WATERFALL', 'fee_first'),

    /*
    | Concessions need an approver when the discount type says so, or when the
    | concession on one request is above this amount (null = no amount limit).
    */
    'concession_approval_above' => env('FEE_CONCESSION_APPROVAL_ABOVE') !== null ? (float) env('FEE_CONCESSION_APPROVAL_ABOVE') : null,

    /*
    | Late fine waiver approval limit. Fines waived above this amount require an
    | administrator or accountant with the fees.concession.approve ability.
    */
    'fine_waiver_approval_above' => env('FEE_FINE_WAIVER_APPROVAL_ABOVE') !== null ? (float) env('FEE_FINE_WAIVER_APPROVAL_ABOVE') : 500.0,

    /*
    | Counter controls.
    |  require_open_shift  - refuse payments from a cashier who has no open shift
    |                        (otherwise the money is recorded but not in any drawer).
    |  max_backdate_days   - furthest back a payment date may be set by someone
    |                        without the fees.backdate ability (null = no limit).
    |  void_window_days    - how long after the payment a receipt can be reverted by
    |                        someone without fees.void.late (null = no limit).
    */
    'require_open_shift' => (bool) env('FEE_REQUIRE_SHIFT', false),
    'max_backdate_days' => env('FEE_MAX_BACKDATE_DAYS', 7) !== null ? (int) env('FEE_MAX_BACKDATE_DAYS', 7) : null,
    'void_window_days' => env('FEE_VOID_WINDOW_DAYS', 7) !== null ? (int) env('FEE_VOID_WINDOW_DAYS', 7) : null,

    /*
    | Online gateway. The webhook (POST /webhooks/razorpay) is refused until a secret is set,
    | because an unsigned request cannot be trusted. auto_post: turn a verified payment
    | straight into a receipt when it is clear what it pays for; otherwise it waits in the
    | Online Transactions inbox for a person.
    */
    'gateway' => [
        'webhook_secret' => env('FEE_GATEWAY_WEBHOOK_SECRET'),
        'auto_post' => (bool) env('FEE_GATEWAY_AUTO_POST', false),
    ],

    /*
    | Accounts posting. Every fee receipt becomes an Accounts income under this head. Cash
    | waits as "cash to bank" until a deposit is recorded; all other modes are added to the
    | bank account with this id (leave empty to post them without touching a bank balance).
    */
    'accounts' => [
        'income_head' => env('FEE_INCOME_HEAD', 'Student Fees'),
        'bank_account_id' => env('FEE_BANK_ACCOUNT_ID'),
    ],

    /*
    | Bank printed on challans. Left empty on purpose: no challan is made until the
    | school sets its own account (there used to be a made-up one).
    */
    'challan_bank' => [
        'name' => env('FEE_CHALLAN_BANK_NAME'),
        'account' => env('FEE_CHALLAN_BANK_ACCOUNT'),
    ],

    /*
    | The school's own UPI ID for the "Scan & Pay" QR on Collect Fees.
    | Leave empty to hide the QR (it used to point at a hard-coded ID).
    */
    'upi' => [
        'vpa' => env('FEE_UPI_ID'),
        'payee_name' => env('FEE_UPI_NAME'),
    ],

];
