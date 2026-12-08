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

        // Teachers keep every academic module; no finance. They hold the CBC
        // abilities because recording rubric evaluations is their job; which
        // teacher may do it in which module is then decided per user by
        // EnsureModuleAllowed, from the admin's grants in config/modules.php.
        'TEACHER' => [
            'cbc.view', 'cbc.manage',
            'idcards.view', 'idcards.manage',
            'certificates.view', 'certificates.manage',
            'students.documents.view', 'students.documents.manage',
            'compliance.view',
            'hr.view', 'hr.manage',
        ],

        // Students and parents access only their own portal views (no admin/finance/staff routes).
        'STUDENT' => ['portal.student'],
        'PARENT' => ['portal.parent'],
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
        'STUDENT' => 'Student',
        'PARENT' => 'Parent / Guardian',
    ],

    'actions' => [

        // ── Who may open which module (admins only) ───────────────────────
        // The screens that hand out per-teacher module access.
        'teachers.permissions' => ['TeacherAccessController@*'],

        // ── Audit log (admins only) ───────────────────────────────────────
        'audit.view' => ['AuditLogController@*'],

        // ── System & AI settings (admins only) ────────────────────────────
        'settings.manage' => ['SettingsController@*', 'SystemUpdateController@*'],

        // ── Public website content (admins only edit; anyone signed in can view) ──
        'website.manage' => ['POST|PUT|PATCH|DELETE SchoolWebsiteController@*'],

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
        'fees.configure' => ['POST|PUT|PATCH|DELETE FeeController@*', 'POST|PUT|PATCH|DELETE ExternalPaymentController@*', 'POST|PUT|PATCH|DELETE BankDepositController@*', 'POST|PUT|PATCH|DELETE YearEndController@*', 'POST|PUT|PATCH|DELETE WriteOffController@*', 'POST|PUT|PATCH|DELETE CreditController@*', 'POST|PUT|PATCH|DELETE RefundController@*', 'POST|PUT|PATCH|DELETE ImportController@*', 'POST|PUT|PATCH|DELETE DataReviewController@*', 'TransportController@feeSettings*'],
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
            'CanteenController@walletTopup', 'CanteenController@confirmTopup', 'CanteenController@rejectTopup',
        ],
        'canteen.manage' => ['POST|PUT|PATCH|DELETE CanteenController@*'],
        'canteen.view' => ['CanteenController@*'],

        // ── Payroll & HR (payroll rules sit above hr.* so accountants keep payroll) ─
        'payroll.manage' => [
            'StaffController@generatePayroll', 'StaffController@togglePayrollStatus',
            'StaffController@updateStaffSalary', 'StaffController@storeSalaryTemplate',
            'StaffController@destroySalaryTemplate', 'StaffController@storeLoan', 'StaffController@repayLoan',
        ],
        'payroll.view' => [
            'StaffController@payroll', 'StaffController@staffSalary',
            'StaffController@salaryTemplates', 'StaffController@loans',
        ],
        'hr.manage' => ['POST|PUT|PATCH|DELETE StaffController@*'],
        'hr.view' => ['StaffController@*'],

        // ── Student & Parent login credentials (admins only) ─────────────
        'students.credentials' => [
            'StudentController@provisionPortalAccount',
            'StudentController@bulkProvisionPortalAccounts',
            'StudentController@provisionParentAccount',
            'StudentController@bulkProvisionParentAccounts',
            'StudentController@toggleParentAccountStatus',
        ],

        // ── Inventory ─────────────────────────────────────────────────────
        'inventory.sales' => [
            'InventoryController@posCreate', 'InventoryController@posStore',
            'InventoryController@salesHistory', 'InventoryController@salesShow',
        ],
        'inventory.purchasing' => [
            'InventoryController@purchaseOrders*', 'InventoryController@grn*', 'InventoryController@supplierPayments*',
        ],

        // ── ID cards (student & staff identity cards) ─────────────────
        // No rule covered the ID card actions, and abilityForRoute returns null for an
        // uncovered action, which EnsureActionAllowed passes through. So every signed-in
        // role — a cashier included — could open any class's roll, read each child's
        // admission number, class, guardian's name and emergency contact on screen, and
        // print or download a sheet of their cards with their photo, date of birth and
        // blood group on it. Printing identity documents for children is an office job,
        // not a counter job.
        'idcards.manage' => [
            'POST|PUT|PATCH|DELETE ModulesController@generateStudentIdCards',
            'POST|PUT|PATCH|DELETE ModulesController@generateStaffIdCards',
            'POST|PUT|PATCH|DELETE ModulesController@storeIdCardTemplate',
            'POST|PUT|PATCH|DELETE ModulesController@setDefaultTemplate',
            'POST|PUT|PATCH|DELETE ModulesController@deleteIdCardTemplate',
        ],
        'idcards.view' => ['ModulesController@idCards*'],

        // ── Certificates & Documents ──────────────────────────────────────
        'certificates.manage' => [
            'POST|PUT|PATCH|DELETE ModulesController@*Certificate*',
            'POST|PUT|PATCH|DELETE ModulesController@generateCertificates',
            'POST|PUT|PATCH|DELETE ModulesController@revokeIssuedCertificate',
            'POST|PUT|PATCH|DELETE ModulesController@handleCertificateRequest',
            'POST|PUT|PATCH|DELETE StudentController@storeExit',
        ],
        'certificates.view' => [
            'ModulesController@certificates*',
            'ModulesController@*Certificate*',
            'ModulesController@exportIssuedCertificates',
            'StudentController@exits',
            'StudentController@printExitTc',
        ],

        // ── Student Verification Documents ────────────────────────────────
        'students.documents.manage' => ['DELETE StudentController@deleteDocument'],
        'students.documents.view' => ['StudentController@downloadDocument'],

        // ── Compliance Document Vault ─────────────────────────────────────
        'compliance.manage' => ['POST|PUT|PATCH|DELETE ComplianceController@*'],
        'compliance.view' => ['ComplianceController@*'],

        // ── Competency-Based Curriculum ───────────────────────────────────
        // No rule covered CbcAcademicsController at all, and abilityForRoute
        // returns null for an uncovered action, which EnsureActionAllowed passes
        // through. EnsureModuleAllowed only gates "managed" roles (TEACHER), so
        // every other signed-in role — accountant, cashier — could create, edit
        // and delete curriculum strands, outcomes and pathways, record rubric
        // evaluations against named children, and print any student's progress
        // card. These two rules put CBC behind the same gate as the rest.
        'cbc.manage' => ['POST|PUT|PATCH|DELETE CbcAcademicsController@*'],
        'cbc.view' => ['CbcAcademicsController@*', 'ManagementController@hpcCbc'],

        // ── Online course sales ───────────────────────────────────────────
        'courses.refund' => ['CourseController@refundOrder'],
        'courses.orders' => [
            'CourseController@orders', 'CourseController@createOrder',
            'CourseController@storeOrder', 'CourseController@receiptOrder',
        ],
    ],

];
