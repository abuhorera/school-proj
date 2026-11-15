<?php

/*
|--------------------------------------------------------------------------
| Roles & permissions (BUGFIX_PLAN Phase 4)
|--------------------------------------------------------------------------
|
| `roles`   — what each user role (users.role) may do. '*' means everything.
| `actions` — which ability a controller action needs. Checked by the
|             EnsureActionAllowed middleware on every /school route.
|
| Action patterns are "Controller@method" with * wildcards, optionally
| prefixed by HTTP verbs, e.g. "POST|PUT|PATCH|DELETE AccountsController@*".
| The FIRST matching rule wins, so specific rules go above general ones.
| Actions that match no rule (academics, attendance, …) are open to every
| signed-in user, as before.
|
*/

return [

    'roles' => [
        'SUPERADMIN' => ['*'],
        'SCHOOL_ADMIN' => ['*'],

        'ACCOUNTANT' => [
            'fees.view', 'fees.collect', 'fees.void', 'fees.concession', 'fees.configure', 'fees.reports',
            'accounts.view', 'accounts.manage',
            'canteen.view', 'canteen.pos', 'canteen.refund', 'canteen.wallets', 'canteen.manage',
            'payroll.view', 'payroll.manage',
            'inventory.sales', 'inventory.purchasing',
            'courses.orders', 'courses.refund',
        ],

        // Counter staff: take money, nothing that gives it back or changes setup.
        'CASHIER' => [
            'fees.view', 'fees.collect',
            'canteen.view', 'canteen.pos',
            'inventory.sales',
            'courses.orders',
        ],

        // Teachers keep every academic module; no finance.
        'TEACHER' => [],
    ],

    /** Role given to accounts whose role is empty or unknown: no finance access. */
    'fallback_role' => 'TEACHER',

    /** Labels for screens. */
    'labels' => [
        'SUPERADMIN' => 'Super Admin',
        'SCHOOL_ADMIN' => 'School Admin',
        'ACCOUNTANT' => 'Accountant',
        'CASHIER' => 'Cashier',
        'TEACHER' => 'Teacher',
    ],

    'actions' => [

        // ── Audit log (admins only) ───────────────────────────────────────
        'audit.view' => ['AuditLogController@*'],

        // ── Fees ──────────────────────────────────────────────────────────
        // Reports show collection by cashier and class: accountants and admins only.
        'fees.reports' => ['ReportController@*'],
        'fees.void' => ['FeeController@revertPayment', 'CreditController@reverse', 'DataReviewController@applyReceipt'],
        // Held by the '*' roles only: close another cashier's shift; void or back-date beyond the limits in config/fees.php.
        // These two are checked in code (Gate), not by route.
        'fees.void.late' => [],
        'fees.backdate' => [],
        'fees.shift.force' => ['FeeController@forceCloseShift'],
        // Approving someone else's concession request (maker-checker, FEES_UPGRADE_PLAN U2).
        // Only roles with '*' have it unless granted; holders also apply concessions directly.
        'fees.concession.approve' => ['FeeController@approveConcession', 'FeeController@rejectConcession', 'WriteOffController@approve', 'WriteOffController@reject', 'YearEndController@unlock', 'RefundController@approve', 'RefundController@reject', 'ImportController@import', 'ImportController@rollback'],
        'fees.concession' => ['FeeController@applyDiscount', 'FeeController@waiveFine', 'FeeController@cancelConcession'],
        'fees.collect' => [
            'FeeController@storePayment', 'FeeController@sendWhatsAppReceipt', 'CreditController@advance',
            'FeeController@openShift', 'FeeController@closeShift',
        ],
        'fees.configure' => ['POST|PUT|PATCH|DELETE FeeController@*', 'POST|PUT|PATCH|DELETE ExternalPaymentController@*', 'POST|PUT|PATCH|DELETE BankDepositController@*', 'POST|PUT|PATCH|DELETE YearEndController@*', 'POST|PUT|PATCH|DELETE WriteOffController@*', 'POST|PUT|PATCH|DELETE CreditController@*', 'POST|PUT|PATCH|DELETE RefundController@*', 'POST|PUT|PATCH|DELETE ImportController@*', 'POST|PUT|PATCH|DELETE DataReviewController@*'],
        'fees.view' => ['FeeController@*', 'ExternalPaymentController@*', 'BankDepositController@*', 'YearEndController@*', 'WriteOffController@*', 'CreditController@*', 'RefundController@*', 'ImportController@*', 'DataReviewController@*'],

        // ── Accounts ──────────────────────────────────────────────────────
        'accounts.manage' => ['POST|PUT|PATCH|DELETE AccountsController@*'],
        'accounts.view' => ['AccountsController@*'],

        // ── Canteen ───────────────────────────────────────────────────────
        'canteen.refund' => ['CanteenController@posVoid', 'CanteenController@refundStore'],
        'canteen.wallets' => [
            'CanteenController@walletOpen', 'CanteenController@walletAdjust', 'CanteenController@walletFreeze',
            'CanteenController@walletPin', 'CanteenController@walletLimits', 'CanteenController@walletCards',
            'POST CanteenController@leavers*',
        ],
        'canteen.pos' => [
            'CanteenController@pos', 'CanteenController@posIdentify', 'CanteenController@posSearch',
            'CanteenController@posHolder', 'CanteenController@posSale', 'CanteenController@posRecent',
            'CanteenController@posSoldOut', 'CanteenController@posTopup', 'CanteenController@posReceipt',
            'CanteenController@walletTopup',
        ],
        'canteen.manage' => ['POST|PUT|PATCH|DELETE CanteenController@*'],
        'canteen.view' => ['CanteenController@*', 'ModulesController@canteen'],

        // ── Payroll (HR) ──────────────────────────────────────────────────
        'payroll.manage' => [
            'StaffController@generatePayroll', 'StaffController@togglePayrollStatus',
            'StaffController@updateStaffSalary', 'StaffController@storeSalaryTemplate',
            'StaffController@destroySalaryTemplate', 'StaffController@storeLoan', 'StaffController@repayLoan',
        ],
        'payroll.view' => [
            'StaffController@payroll', 'StaffController@staffSalary',
            'StaffController@salaryTemplates', 'StaffController@loans',
        ],

        // ── Inventory ─────────────────────────────────────────────────────
        'inventory.sales' => [
            'InventoryController@posCreate', 'InventoryController@posStore',
            'InventoryController@salesHistory', 'InventoryController@salesShow',
        ],
        'inventory.purchasing' => [
            'InventoryController@purchaseOrders*', 'InventoryController@grn*', 'InventoryController@supplierPayments*',
        ],

        // ── Online course sales ───────────────────────────────────────────
        'courses.refund' => ['CourseController@refundOrder'],
        'courses.orders' => [
            'CourseController@orders', 'CourseController@createOrder',
            'CourseController@storeOrder', 'CourseController@receiptOrder',
        ],
    ],

];
