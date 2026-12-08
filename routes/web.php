<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\ExternalPaymentController;
use App\Http\Controllers\BankDepositController;
use App\Http\Controllers\YearEndController;
use App\Http\Controllers\WriteOffController;
use App\Http\Controllers\CreditController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\DataReviewController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\GatewayWebhookController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ExamController;
use App\Http\Controllers\ParentPortalController;
use App\Http\Controllers\PortalServicesController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\AcademicsController;
use App\Http\Controllers\DailyReportController;
use App\Http\Controllers\SchoolWebsiteController;
use App\Http\Controllers\ModulesController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccountsController;
use App\Http\Controllers\FrontOfficeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\CbcAcademicsController;
use App\Http\Controllers\OnlineExamController;
use App\Http\Controllers\PtmController;
use App\Http\Controllers\LessonPlannerController;
use App\Http\Controllers\OsmController;
use App\Http\Controllers\QrAttendanceController;
use App\Http\Controllers\BiometricDeviceController;
use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\ComplianceController;
use App\Http\Controllers\PrivacyComplianceController;
use App\Http\Controllers\HpcController;
use App\Http\Controllers\ClassroomController;
use App\Http\Controllers\CommunicateController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\TransportController;
use App\Http\Controllers\HostelController;
use App\Http\Controllers\HelpCenterController;
use App\Http\Controllers\AssetManagementController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\AlumniController;
use App\Http\Controllers\LabController;
use App\Http\Controllers\CanteenController;
use App\Http\Controllers\CourseController;

// Payment gateway callbacks: no login, no CSRF; the signature is checked in the controller.
Route::post('/webhooks/razorpay', [GatewayWebhookController::class, 'razorpay'])->middleware('throttle:120,1')->name('webhooks.razorpay');

// Public IDPS Bachhol website (no login). Content: config/idps.php
// The homepage is the public site; the ERP is reached via /login → /school/dashboard.
Route::get('/', [\App\Http\Controllers\PublicSiteController::class, 'home'])->name('site.home');
Route::redirect('/site', '/', 301);

Route::prefix('site')->name('site.')->controller(\App\Http\Controllers\PublicSiteController::class)->group(function () {
    Route::get('/about-us', 'about')->name('about');
    Route::get('/academics', 'academics')->name('academics');
    Route::get('/admissions', 'admissions')->name('admissions');
    Route::get('/facilities', 'facilities')->name('facilities');
    Route::get('/student-life', 'studentLife')->name('student-life');
    Route::get('/gallery', 'gallery')->name('gallery');
    Route::get('/news-events', 'news')->name('news');
    Route::get('/mandatory-disclosure', 'disclosure')->name('disclosure');
    Route::get('/contact-us', 'contact')->name('contact');
    Route::post('/enquiry', 'enquire')->middleware('throttle:6,1')->name('enquire');
});

// Authentication & Demo Logins
Route::get('/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('login');
// 10 attempts per minute per IP. The teacher panel on the login page posts to
// this same route, so it is throttled and validated identically.
Route::post('/login', [AuthController::class, 'login'])->middleware(['guest', 'throttle:10,1']);
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->middleware('guest')->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware(['guest', 'throttle:5,1'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->middleware('guest')->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware(['guest', 'throttle:10,1'])->name('password.update');
Route::get('/demo-login/{role}', [AuthController::class, 'demoLogin'])->middleware(['guest', 'throttle:100,1'])->name('demo.login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Public Certificate Authenticity Verification
Route::get('/verify-certificate/{code?}', [ModulesController::class, 'verifyCertificate'])->name('certificates.verify');

// Theme Switcher Route
Route::get('/set-theme/{theme}', function ($theme) {
    return redirect()->back()->withCookie(cookie()->forever('erp_theme', $theme));
})->name('theme.set');

// Student & Parent Self-Service Portal Routes
Route::prefix('portal')->middleware(['auth', 'action.allowed', 'password.changed'])->group(function () {
    Route::get('/change-password', [StudentPortalController::class, 'editPassword'])->name('portal.password.edit');
    Route::post('/change-password', [StudentPortalController::class, 'updatePassword'])->name('portal.password.update');

    Route::get('/timetable', [StudentPortalController::class, 'timetable'])->name('portal.timetable');
    Route::get('/attendance', [StudentPortalController::class, 'attendance'])->name('portal.attendance');
    Route::post('/leave-requests', [StudentPortalController::class, 'storeLeaveRequest'])->name('portal.leave.store');
    Route::get('/leave-requests/{id}/attachment', [StudentPortalController::class, 'downloadLeaveAttachment'])->where('id', '[0-9]+')->name('portal.leave.attachment');

    Route::get('/academics', [StudentPortalController::class, 'academics'])->name('portal.academics');
    Route::get('/homework/{id}/download', [StudentPortalController::class, 'downloadHomeworkFile'])->where('id', '[0-9]+')->name('portal.homework.download');
    Route::post('/homework/{id}/submit', [StudentPortalController::class, 'submitHomework'])->where('id', '[0-9]+')->name('portal.homework.submit');
    Route::get('/study-material/{id}/download', [StudentPortalController::class, 'downloadMaterial'])->where('id', '[0-9]+')->name('portal.material.download');

    Route::get('/exam-schedule', [StudentPortalController::class, 'examSchedule'])->name('portal.exam-schedule');
    Route::get('/admit-card/{student_id}/{exam_id?}', [StudentPortalController::class, 'admitCard'])->where('student_id', '[0-9]+')->name('portal.admit-card');

    Route::get('/online-exams', [StudentPortalController::class, 'onlineExams'])->name('portal.online-exams');
    Route::get('/online-exams/{id}/take', [StudentPortalController::class, 'takeOnlineExam'])->where('id', '[0-9]+')->name('portal.online-exams.take');
    Route::post('/online-exams/{id}/submit', [StudentPortalController::class, 'submitOnlineExam'])->where('id', '[0-9]+')->name('portal.online-exams.submit');
    Route::get('/online-exams/attempt/{attemptId}', [StudentPortalController::class, 'onlineExamResult'])->where('attemptId', '[0-9]+')->name('portal.online-exams.result');

    Route::get('/fees', [StudentPortalController::class, 'fees'])->name('portal.fees');
    Route::post('/fees/challan', [StudentPortalController::class, 'generateChallan'])->name('portal.fees.challan');
    Route::get('/fees/challan/{id}', [StudentPortalController::class, 'printChallan'])->where('id', '[0-9]+')->name('portal.fees.challan.print');
    Route::post('/fees/pay-online', [StudentPortalController::class, 'initiateOnlinePayment'])->name('portal.fees.pay-online');
    Route::get('/fees/receipt/{id}', [StudentPortalController::class, 'feeReceipt'])->where('id', '[0-9]+')->name('portal.fees.receipt');

    Route::get('/notices', [StudentPortalController::class, 'notices'])->name('portal.notices');
    Route::get('/campus', [StudentPortalController::class, 'campus'])->name('portal.campus');
    Route::post('/canteen/limit', [StudentPortalController::class, 'updateCanteenLimit'])->name('portal.canteen.limit');

    Route::get('/courses', [PortalServicesController::class, 'courses'])->name('portal.courses');
    Route::get('/engagement', [PortalServicesController::class, 'engagement'])->name('portal.engagement');
    Route::post('/surveys/{id}/submit', [PortalServicesController::class, 'submitSurvey'])->where('id', '[0-9]+')->name('portal.surveys.submit');
    Route::post('/complaints', [PortalServicesController::class, 'storeComplaint'])->name('portal.complaints.store');
    Route::get('/documents/{id}/download', [PortalServicesController::class, 'downloadDocument'])->where('id', '[0-9]+')->name('portal.documents.download');
    Route::get('/certificates/{id}/print', [PortalServicesController::class, 'printCertificate'])->where('id', '[0-9]+')->name('portal.certificates.print');
    Route::post('/certificate-requests', [PortalServicesController::class, 'storeCertificateRequest'])->name('portal.certificate-requests.store');

    Route::get('/profile', [StudentPortalController::class, 'profile'])->name('portal.profile');
    Route::post('/profile/request-update', [StudentPortalController::class, 'storeProfileUpdateRequest'])->name('portal.profile.request-update');

    Route::get('/my-progress-reports', [StudentPortalController::class, 'index'])->name('portal.progress-reports.index');
    Route::get('/my-progress-reports/upload/{id}/download', [StudentPortalController::class, 'downloadUploaded'])->where('id', '[0-9]+')->name('portal.progress-reports.upload-download');
    Route::get('/my-progress-reports/{student_id}/pdf/{exam_id?}', [StudentPortalController::class, 'downloadPdf'])->where('student_id', '[0-9]+')->name('portal.progress-reports.pdf');
    Route::get('/my-progress-reports/{student_id}/{exam_id?}', [StudentPortalController::class, 'show'])->where('student_id', '[0-9]+')->name('portal.progress-reports.show');
    Route::post('/ai-helper', [StudentPortalController::class, 'aiHelper'])->name('portal.ai-helper');

    // Dedicated Parent / Guardian Portal Services
    Route::prefix('parent')->name('portal.parent.')->group(function () {
        Route::get('/transport', [ParentPortalController::class, 'transport'])->name('transport');
        Route::get('/gate-passes', [ParentPortalController::class, 'gatePasses'])->name('gate-passes');
        Route::post('/gate-passes', [ParentPortalController::class, 'storeGatePass'])->name('gate-passes.store');
        Route::get('/consents', [ParentPortalController::class, 'consents'])->name('consents');
        Route::post('/consents', [ParentPortalController::class, 'updateConsent'])->name('consents.update');
        Route::post('/fee-concession', [ParentPortalController::class, 'storeConcessionRequest'])->name('concession.store');
        Route::post('/canteen/topup', [ParentPortalController::class, 'requestCanteenTopup'])->name('canteen.topup');
        Route::post('/ptm/{id}/rsvp', [ParentPortalController::class, 'rsvpPtm'])->where('id', '[0-9]+')->name('ptm.rsvp');
        Route::get('/daily-reports', [ParentPortalController::class, 'dailyReports'])->name('daily-reports');
    });
});

Route::post('/dashboard/ai-morning-briefing', [DashboardController::class, 'aiMorningBriefing'])
    ->middleware(['auth', 'action.allowed'])
    ->name('dashboard.ai-morning-briefing');

// Protected School ERP Routes
Route::prefix('school')->middleware(['auth', 'action.allowed', 'module.allowed', 'password.changed'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/audit-log', [\App\Http\Controllers\AuditLogController::class, 'index'])->name('audit.index');

    // =========================================================================
    // ADMIN SETTINGS & AI CREDENTIALS (admins only)
    // =========================================================================
    Route::prefix('settings')->name('settings.')
        ->controller(\App\Http\Controllers\SettingsController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/ai', 'updateAi')->name('ai.update');
            Route::post('/ai/test', 'testAiConnection')->name('ai.test');
            Route::post('/portal-modules', 'updatePortalModules')->name('portal-modules.update');
        });

    Route::prefix('settings/updates')->name('settings.updates')
        ->controller(\App\Http\Controllers\SystemUpdateController::class)->group(function () {
            Route::get('/', 'index');
            Route::post('/inspect', 'inspect')->name('.inspect');
            Route::post('/apply', 'apply')->name('.apply');
            Route::post('/rollback', 'rollback')->name('.rollback');
            Route::get('/manifest-sample', 'downloadManifestSample')->name('.manifest-sample');
        });

    // =========================================================================
    // TEACHER ROLE & MODULE ACCESS (admin panel)
    // Who may open which module. Guarded twice: the 'teachers.permissions'
    // ability in config/permissions.php and an unrestricted-role check in the
    // controller's constructor.
    // =========================================================================
    Route::prefix('teacher-access')->name('teacher-access.')
        ->controller(\App\Http\Controllers\TeacherAccessController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/bulk-apply', 'bulkApply')->name('bulk-apply');

            Route::get('/role-template', 'roleDefaults')->name('role-defaults');
            Route::post('/role-template', 'updateRoleDefaults')->name('role-defaults.update');

            Route::get('/presets', 'presets')->name('presets');
            Route::post('/presets', 'storePreset')->name('presets.store');
            Route::put('/presets/{preset}', 'updatePreset')->name('presets.update');
            Route::delete('/presets/{preset}', 'destroyPreset')->name('presets.destroy');

            Route::get('/{user}', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
            Route::post('/{user}/reset', 'resetToRole')->name('reset');
            Route::post('/{user}/apply-preset', 'applyPreset')->name('apply-preset');
            Route::post('/{user}/copy-from', 'copyFrom')->name('copy-from');
            Route::post('/{user}/toggle-active', 'toggleActive')->name('toggle-active');
        });

    // =========================================================================
    // 🔥 COMPLETE 16 FINANCE & FEES SUB-MODULES (Exact match to demo)
    // =========================================================================
    Route::get('/fees', [FeeController::class, 'dashboard'])->name('fees.index');
    Route::get('/fees-dashboard', [FeeController::class, 'dashboard'])->name('fees.dashboard');
    Route::get('/collect-fees', [FeeController::class, 'collect'])->name('fees.collect');
    Route::get('/fees/collect', [FeeController::class, 'collect']); // alias
    Route::get('/collect-fees/fine-quote', [FeeController::class, 'fineQuote'])->name('fees.fine-quote');
    Route::get('/collect-fees/rapid/student-suggestions', [FeeController::class, 'studentSuggestions'])->name('fees.student-suggestions');
    Route::get('/collect-fees/data', [FeeController::class, 'collectFeesData'])->name('fees.collect.data');
    Route::get('/get-sections/{class_id}', [FeeController::class, 'getSections'])->name('fees.get-sections');
    Route::post('/collect-fees/pay', [FeeController::class, 'storePayment'])->name('fees.pay');
    Route::post('/collect-fees/store', [FeeController::class, 'storePayment'])->name('fees.collect.store');
    Route::post('/apply-discount', [FeeController::class, 'applyDiscount'])->name('fees.apply-discount');
    Route::post('/collect-fees/waive-fine', [FeeController::class, 'waiveFine'])->name('fees.waive-fine');
    Route::post('/collect-fees/revert/{id}', [FeeController::class, 'revertPayment'])->name('fees.revert-payment');
    Route::get('/receipts/{id}', [FeeController::class, 'receipt'])->name('fees.receipt.alias');
    Route::get('/due-fees', [FeeController::class, 'dueFees'])->name('fees.due');
    Route::get('/fees/due', [FeeController::class, 'dueFees']); // alias
    Route::get('/transactions', [FeeController::class, 'transactions'])->name('fees.transactions');
    Route::get('/online-payments', [FeeController::class, 'onlinePayments'])->name('fees.online');
    Route::get('/fee-challans', [FeeController::class, 'challans'])->name('fees.challans');
    Route::post('/fee-challans', [ExternalPaymentController::class, 'generateChallan'])->name('fees.challans.generate');
    Route::get('/fee-challans/{id}/print', [ExternalPaymentController::class, 'printChallan'])->name('fees.challans.print');
    Route::post('/fee-challans/{id}/paid', [ExternalPaymentController::class, 'markChallanPaid'])->name('fees.challans.paid');
    Route::post('/fee-challans/{id}/cancel', [ExternalPaymentController::class, 'cancelChallan'])->name('fees.challans.cancel');
    Route::post('/fees/external/{type}/{id}/post', [ExternalPaymentController::class, 'post'])->whereIn('type', ['online', 'challan'])->name('fees.external.post');
    Route::post('/fees/external/{type}/{id}/link', [ExternalPaymentController::class, 'link'])->whereIn('type', ['online', 'challan'])->name('fees.external.link');
    Route::post('/fees/external/{type}/{id}/settle', [ExternalPaymentController::class, 'settle'])->whereIn('type', ['online', 'challan'])->name('fees.external.settle');
    Route::post('/fees/external/{type}/{id}/credit', [ExternalPaymentController::class, 'creditToAdvance'])->whereIn('type', ['online', 'challan'])->name('fees.external.credit');
    Route::get('/assign-fees', [FeeController::class, 'assignFees'])->name('fees.assign');
    Route::post('/assign-fees', [FeeController::class, 'storeAssignFees'])->name('fees.assign.store');
    Route::get('/fees-carry-forward', [YearEndController::class, 'index'])->name('fees.carry-forward');
    Route::post('/fees-carry-forward', [YearEndController::class, 'run'])->name('fees.carry-forward.run');
    Route::post('/fees/sessions/{id}/lock', [YearEndController::class, 'lock'])->name('fees.sessions.lock');
    Route::post('/fees/sessions/{id}/unlock', [YearEndController::class, 'unlock'])->name('fees.sessions.unlock');
    Route::post('/fees/credit/advance', [CreditController::class, 'advance'])->name('fees.credit.advance');
    Route::post('/fees/credit/apply', [CreditController::class, 'apply'])->name('fees.credit.apply');
    Route::post('/fees/credit/reverse', [CreditController::class, 'reverse'])->name('fees.credit.reverse');
    Route::get('/fees/refunds', [RefundController::class, 'index'])->name('fees.refunds');
    Route::post('/fees/refunds', [RefundController::class, 'store'])->name('fees.refunds.store');
    Route::post('/fees/refunds/{id}/approve', [RefundController::class, 'approve'])->name('fees.refunds.approve');
    Route::post('/fees/refunds/{id}/reject', [RefundController::class, 'reject'])->name('fees.refunds.reject');
    Route::post('/fees/refunds/{id}/cancel', [RefundController::class, 'cancel'])->name('fees.refunds.cancel');
    Route::get('/fees/write-offs', [WriteOffController::class, 'index'])->name('fees.write-offs');
    Route::post('/fees/write-offs', [WriteOffController::class, 'store'])->name('fees.write-offs.store');
    Route::post('/fees/write-offs/{id}/approve', [WriteOffController::class, 'approve'])->name('fees.write-offs.approve');
    Route::post('/fees/write-offs/{id}/reject', [WriteOffController::class, 'reject'])->name('fees.write-offs.reject');
    Route::post('/fees/write-offs/{id}/cancel', [WriteOffController::class, 'cancel'])->name('fees.write-offs.cancel');
    Route::get('/fee-groups', [FeeController::class, 'feeGroups'])->name('fees.groups');
    Route::post('/fee-groups', [FeeController::class, 'storeFeeGroup'])->name('fees.groups.store');
    Route::post('/fee-groups/{id}/update', [FeeController::class, 'updateFeeGroup'])->name('fees.groups.update');
    Route::put('/fee-groups/{id}', [FeeController::class, 'updateFeeGroup']);
    Route::post('/fee-groups/{id}/delete', [FeeController::class, 'deleteFeeGroup'])->name('fees.groups.delete');
    Route::delete('/fee-groups/{id}', [FeeController::class, 'deleteFeeGroup']);
    Route::post('/fee-groups/{id}/clone', [FeeController::class, 'cloneFeeGroup'])->name('fees.groups.clone');
    Route::post('/fee-groups/{id}/assign', [FeeController::class, 'quickAssignFeeGroup'])->name('fees.groups.assign');
    Route::get('/fee-groups/{id}/data', [FeeController::class, 'getFeeGroupData'])->name('fees.groups.data');
    Route::post('/fee-groups/{id}/copy-to-session', [FeeController::class, 'copyFeeGroupToSession'])->name('fees.groups.copy-session');
    Route::get('/fee-groups/{id}/assign-preview', [FeeController::class, 'assignPreview'])->name('fees.groups.assign-preview');
    Route::post('/fee-masters/{id}/revise', [FeeController::class, 'revisePrice'])->name('fees.masters.revise');
    Route::post('/student-fee-items/{id}/remove', [FeeController::class, 'removeFeeItem'])->name('fees.items.remove');
    Route::post('/fee-heads', [FeeController::class, 'storeFeeHead'])->name('fees.heads.store');
    Route::get('/fee-discounts', [FeeController::class, 'feeDiscounts'])->name('fees.discounts');
    Route::post('/fee-discounts', [FeeController::class, 'storeDiscount'])->name('fees.discounts.store');
    Route::post('/fee-discounts/{id}', [FeeController::class, 'updateDiscount'])->name('fees.discounts.update');
    Route::post('/fee-discounts/{id}/toggle', [FeeController::class, 'toggleDiscount'])->name('fees.discounts.toggle');
    Route::post('/fee-concessions/{id}/approve', [FeeController::class, 'approveConcession'])->name('fees.concessions.approve');
    Route::post('/fee-concessions/{id}/reject', [FeeController::class, 'rejectConcession'])->name('fees.concessions.reject');
    Route::post('/fee-concessions/{id}/cancel', [FeeController::class, 'cancelConcession'])->name('fees.concessions.cancel');
    Route::get('/fee-types', [FeeController::class, 'feeTypes'])->name('fees.types');
    Route::get('/due-slips', [FeeController::class, 'dueSlips'])->name('fees.due-slips');
    Route::post('/due-slips/generate', [FeeController::class, 'generateDueSlips'])->name('fees.due-slips.generate');
    Route::get('/due-slips/print', [FeeController::class, 'printDueSlips'])->name('fees.due-slips.print');
    Route::post('/fees/reminders', [FeeController::class, 'sendReminders'])->name('fees.reminders');
    Route::get('/fees/students/{id}/statement', [FeeController::class, 'studentStatement'])->name('fees.statement');
    Route::get('/due-slips/history', [FeeController::class, 'dueSlipHistory'])->name('fees.due-slips-history');
    Route::get('/fee-audit', [FeeController::class, 'feeAudit'])->name('fees.audit');
    Route::get('/fees/reports', [ReportController::class, 'index'])->name('fees.reports');
    Route::get('/fees/reports/export/{key}', [ReportController::class, 'export'])->name('fees.reports.export');
    Route::get('/fees/data-review', [DataReviewController::class, 'index'])->name('fees.data-review');
    Route::post('/fees/data-review/mark', [DataReviewController::class, 'mark'])->name('fees.data-review.mark');
    Route::post('/fees/data-review/receipts/{id}/apply', [DataReviewController::class, 'applyReceipt'])->name('fees.data-review.apply');
    Route::get('/fee-imports', [ImportController::class, 'index'])->name('fees.imports');
    Route::get('/fee-imports/template/{type}', [ImportController::class, 'template'])->name('fees.imports.template');
    Route::post('/fee-imports/check', [ImportController::class, 'check'])->name('fees.imports.check');
    Route::get('/fee-imports/{id}', [ImportController::class, 'show'])->whereNumber('id')->name('fees.imports.show');
    Route::post('/fee-imports/{id}/import', [ImportController::class, 'import'])->whereNumber('id')->name('fees.imports.import');
    Route::post('/fee-imports/{id}/rollback', [ImportController::class, 'rollback'])->whereNumber('id')->name('fees.imports.rollback');
    Route::post('/fee-imports/{id}/discard', [ImportController::class, 'discard'])->whereNumber('id')->name('fees.imports.discard');
    Route::get('/fee-fine-rules', [FeeController::class, 'fineRules'])->name('fees.fine-rules');
    Route::post('/fee-fine-rules', [FeeController::class, 'storeFineRule'])->name('fees.fine-rules.store');
    Route::post('/fee-fine-rules/{id}', [FeeController::class, 'updateFineRule'])->name('fees.fine-rules.update');
    Route::post('/fee-fine-rules/{id}/toggle', [FeeController::class, 'toggleFineRule'])->name('fees.fine-rules.toggle');
    Route::post('/fee-fine-rules/{id}/delete', [FeeController::class, 'deleteFineRule'])->name('fees.fine-rules.delete');
    Route::get('/fees/receipt/{id}', [FeeController::class, 'receipt'])->name('fees.receipt');
    Route::post('/fees/receipts/{id}/send-whatsapp', [FeeController::class, 'sendWhatsAppReceipt'])->name('fees.receipt.whatsapp');
    Route::get('/fees/deposits', [BankDepositController::class, 'index'])->name('fees.deposits');
    Route::post('/fees/deposits', [BankDepositController::class, 'store'])->name('fees.deposits.store');
    Route::get('/fees/shifts', [FeeController::class, 'shiftRegister'])->name('fees.shifts');
    Route::post('/fees/shifts/open', [FeeController::class, 'openShift'])->name('fees.shifts.open');
    Route::post('/fees/shifts/{id}/close', [FeeController::class, 'closeShift'])->name('fees.shifts.close');
    Route::post('/fees/shifts/{id}/force-close', [FeeController::class, 'forceCloseShift'])->name('fees.shifts.force-close');
    Route::get('/fees/shifts/{id}/z-report', [FeeController::class, 'zReport'])->name('fees.shifts.z-report');
    Route::get('/fees/students/{student_id}/siblings', [FeeController::class, 'siblingSuggestions'])->name('fees.siblings');

    // =========================================================================
    // 🔥 COMPLETE ACCOUNTS & BOOKKEEPING SUITE (Exact match to demo)
    // =========================================================================
    Route::get('/accounting/dashboard', [AccountsController::class, 'dashboard'])->name('accounts.dashboard');
    Route::get('/accounts/dashboard', [AccountsController::class, 'dashboard']); // alias
    
    // Incomes
    Route::get('/accounts/incomes', [AccountsController::class, 'incomes'])->name('accounts.incomes.index');
    Route::get('/accounts/incomes/create', [AccountsController::class, 'createIncome'])->name('accounts.incomes.create');
    Route::post('/accounts/incomes', [AccountsController::class, 'storeIncome'])->name('accounts.incomes.store');
    Route::delete('/accounts/incomes/{id}', [AccountsController::class, 'destroyIncome'])->name('accounts.incomes.destroy');

    // Expenses
    Route::get('/accounts/expenses', [AccountsController::class, 'expenses'])->name('accounts.expenses.index');
    Route::get('/accounts/expenses/create', [AccountsController::class, 'createExpense'])->name('accounts.expenses.create');
    Route::post('/accounts/expenses', [AccountsController::class, 'storeExpense'])->name('accounts.expenses.store');
    Route::delete('/accounts/expenses/{id}', [AccountsController::class, 'destroyExpense'])->name('accounts.expenses.destroy');

    // Income Heads
    Route::get('/accounts/income-heads', [AccountsController::class, 'incomeHeads'])->name('accounts.income-heads.index');
    Route::get('/accounts/income-heads/create', [AccountsController::class, 'createIncomeHead'])->name('accounts.income-heads.create');
    Route::post('/accounts/income-heads', [AccountsController::class, 'storeIncomeHead'])->name('accounts.income-heads.store');
    Route::delete('/accounts/income-heads/{id}', [AccountsController::class, 'destroyIncomeHead'])->name('accounts.income-heads.destroy');

    // Expense Heads
    Route::get('/accounts/expense-heads', [AccountsController::class, 'expenseHeads'])->name('accounts.expense-heads.index');
    Route::get('/accounts/expense-heads/create', [AccountsController::class, 'createExpenseHead'])->name('accounts.expense-heads.create');
    Route::post('/accounts/expense-heads', [AccountsController::class, 'storeExpenseHead'])->name('accounts.expense-heads.store');
    Route::delete('/accounts/expense-heads/{id}', [AccountsController::class, 'destroyExpenseHead'])->name('accounts.expense-heads.destroy');

    // Bank Accounts
    Route::get('/bank-accounts', [AccountsController::class, 'bankAccounts'])->name('accounts.bank-accounts.index');
    Route::post('/bank-accounts', [AccountsController::class, 'storeBankAccount'])->name('accounts.bank-accounts.store');
    Route::delete('/bank-accounts/{id}', [AccountsController::class, 'destroyBankAccount'])->name('accounts.bank-accounts.destroy');

    // Day Book & Chart of Accounts
    Route::get('/accounting/day-book', [AccountsController::class, 'dayBook'])->name('accounts.day-book');
    Route::get('/accounting/chart-of-accounts', [AccountsController::class, 'chartOfAccounts'])->name('accounts.chart-of-accounts');

    // MANAGEMENT SUITE ROUTES (Remaining Modules)
    Route::prefix('management')->name('management.')->group(function () {
        Route::get('/', [ManagementController::class, 'index'])->name('index');
        Route::get('/front-office', [ManagementController::class, 'frontOffice'])->name('front-office');
        Route::get('/accounts', [AccountsController::class, 'dashboard'])->name('accounts');
        Route::get('/classrooms', [ManagementController::class, 'classrooms'])->name('classrooms');
        Route::get('/ptm-lesson-planner', [ManagementController::class, 'ptmLessonPlanner'])->name('ptm-lessons');
        Route::get('/compliance', [ManagementController::class, 'compliance'])->name('compliance');
        Route::get('/attendance-devices', [ManagementController::class, 'attendanceDevices'])->name('devices');
        Route::get('/hpc-cbc', [ManagementController::class, 'hpcCbc'])->name('hpc-cbc');
    });

    // =========================================================================
    // 🔥 ACADEMICS MODULE (11 Sub-Modules Matching Live MultiSchool ERP Demo)
    // =========================================================================
    // 1. Academic Dashboard
    Route::get('/academics/dashboard', [AcademicsController::class, 'dashboard'])->name('academics.dashboard');
    Route::get('/academics', [AcademicsController::class, 'dashboard'])->name('academics.index');

    // 2. Academic Sessions
    Route::get('/academic-sessions', [AcademicsController::class, 'sessions'])->name('academics.sessions');
    Route::post('/academic-sessions', [AcademicsController::class, 'storeSession'])->name('academics.sessions.store');
    Route::post('/academic-sessions/{id}/set-current', [AcademicsController::class, 'setCurrentSession'])->name('academics.sessions.set-current');
    Route::get('/academics/sessions', [AcademicsController::class, 'sessions'])->name('academics.sessions.alias');

    // 3. Classes
    Route::get('/classes', [AcademicsController::class, 'classes'])->name('academics.classes');
    Route::post('/classes', [AcademicsController::class, 'storeClass'])->name('academics.classes.store');
    Route::post('/classes/{id}/delete', [AcademicsController::class, 'deleteClass'])->name('academics.classes.delete');
    Route::get('/academics/classes', [AcademicsController::class, 'classes'])->name('academics.classes.alias');

    // 4. Sections
    Route::get('/sections', [AcademicsController::class, 'sections'])->name('academics.sections');
    Route::post('/sections', [AcademicsController::class, 'storeSection'])->name('academics.sections.store');
    Route::post('/sections/{id}/update', [AcademicsController::class, 'updateSection'])->name('academics.sections.update');
    Route::post('/sections/{id}/delete', [AcademicsController::class, 'deleteSection'])->name('academics.sections.delete');
    Route::get('/academics/sections', [AcademicsController::class, 'sections'])->name('academics.sections.alias');

    // 5. Subjects
    Route::get('/subjects', [AcademicsController::class, 'subjects'])->name('academics.subjects');
    Route::post('/subjects', [AcademicsController::class, 'storeSubject'])->name('academics.subjects.store');
    Route::post('/subjects/{id}/delete', [AcademicsController::class, 'deleteSubject'])->name('academics.subjects.delete');
    Route::get('/academics/subjects', [AcademicsController::class, 'subjects'])->name('academics.subjects.alias');

    // 6. Assign Subjects
    Route::get('/assign-subjects', [AcademicsController::class, 'assignSubjects'])->name('academics.assign-subjects');
    Route::post('/assign-subjects', [AcademicsController::class, 'storeAssignSubjects'])->name('academics.assign-subjects.store');

    // 7. Assign Electives
    Route::get('/assign-electives', [AcademicsController::class, 'assignElectives'])->name('academics.assign-electives');
    Route::post('/assign-electives', [AcademicsController::class, 'storeAssignElectives'])->name('academics.assign-electives.store');

    // 8. Assign Class Teacher
    Route::get('/assign-class-teacher', [AcademicsController::class, 'assignClassTeacher'])->name('academics.assign-class-teacher');
    Route::post('/assign-class-teacher', [AcademicsController::class, 'storeClassTeacher'])->name('academics.assign-class-teacher.store');

    // 9. Manage Periods (Time Slots)
    Route::get('/time-slots', [AcademicsController::class, 'timeSlots'])->name('academics.time-slots');
    Route::get('/period-sets', [AcademicsController::class, 'timeSlots'])->name('academics.period-sets');
    Route::post('/time-slots', [AcademicsController::class, 'storeTimeSlot'])->name('academics.time-slots.store');
    Route::post('/time-slots/{id}/delete', [AcademicsController::class, 'deleteTimeSlot'])->name('academics.time-slots.delete');

    // 10. Class Timetable
    Route::get('/timetable', [AcademicsController::class, 'timetable'])->name('academics.timetable');
    Route::post('/timetable/save-slot', [AcademicsController::class, 'saveSlot'])->name('academics.timetable.save-slot');
    Route::get('/academics/timetable', [AcademicsController::class, 'timetable'])->name('academics.timetable.alias');

    // 11. Promote Students
    Route::get('/promote-students', [AcademicsController::class, 'promoteStudents'])->name('academics.promote-students');
    Route::post('/promote-students', [AcademicsController::class, 'executePromotion'])->name('academics.promote-students.store');
    Route::get('/academics/promote', [AcademicsController::class, 'promoteStudents'])->name('academics.promote');

    // 12. Daily Teacher Reports (Faculty Teaching Log & Admin Oversight)
    Route::get('/daily-reports', [DailyReportController::class, 'index'])->name('daily-reports.index');
    Route::get('/daily-reports/entry/{date?}', [DailyReportController::class, 'edit'])->name('daily-reports.edit');
    Route::post('/daily-reports/save', [DailyReportController::class, 'save'])->name('daily-reports.save');
    Route::get('/daily-reports/admin', [DailyReportController::class, 'adminOverview'])->name('daily-reports.admin');
    Route::get('/daily-reports/export', [DailyReportController::class, 'exportCsv'])->name('daily-reports.export');
    Route::get('/daily-reports/{id}/print', [DailyReportController::class, 'print'])->where('id', '[0-9]+')->name('daily-reports.print');
    Route::post('/daily-reports/{id}/review', [DailyReportController::class, 'review'])->where('id', '[0-9]+')->name('daily-reports.review');

    // =========================================================================
    // 🔥 FRONT OFFICE MODULE (8 Sub-Modules Exact Match)
    // =========================================================================
    Route::prefix('front-office')->name('front-office.')->group(function () {
        // 1. Dashboard
        Route::get('/dashboard', [FrontOfficeController::class, 'dashboard'])->name('dashboard');
        Route::get('/', [FrontOfficeController::class, 'dashboard'])->name('index');

        // 2. Admission Enquiries
        Route::get('/admission-enquiries', [FrontOfficeController::class, 'admissionEnquiries'])->name('admission-enquiries');
        Route::get('/admission-enquiries/create', [FrontOfficeController::class, 'createAdmissionEnquiry'])->name('admission-enquiries.create');
        Route::post('/admission-enquiries', [FrontOfficeController::class, 'storeAdmissionEnquiry'])->name('admission-enquiries.store');
        Route::post('/admission-enquiries/{id}/delete', [FrontOfficeController::class, 'deleteAdmissionEnquiry'])->name('admission-enquiries.delete');

        // 3. Visitor Book
        Route::get('/visitor-logs', [FrontOfficeController::class, 'visitorLogs'])->name('visitor-logs');
        Route::get('/visitor-logs/create', [FrontOfficeController::class, 'createVisitorLog'])->name('visitor-logs.create');
        Route::post('/visitor-logs', [FrontOfficeController::class, 'storeVisitorLog'])->name('visitor-logs.store');
        Route::post('/visitor-logs/{id}/out', [FrontOfficeController::class, 'markVisitorOut'])->name('visitor-logs.out');
        Route::post('/visitor-logs/{id}/delete', [FrontOfficeController::class, 'deleteVisitorLog'])->name('visitor-logs.delete');

        // 4. Complaints
        Route::get('/complaints', [FrontOfficeController::class, 'complaints'])->name('complaints');
        Route::get('/complaints/create', [FrontOfficeController::class, 'createComplaint'])->name('complaints.create');
        Route::post('/complaints', [FrontOfficeController::class, 'storeComplaint'])->name('complaints.store');
        Route::post('/complaints/{id}/resolve', [FrontOfficeController::class, 'resolveComplaint'])->name('complaints.resolve');
        Route::post('/complaints/{id}/delete', [FrontOfficeController::class, 'deleteComplaint'])->name('complaints.delete');

        // 5. Postal Records
        Route::get('/postal-records', [FrontOfficeController::class, 'postalRecords'])->name('postal-records');
        Route::get('/postal-records/create', [FrontOfficeController::class, 'createPostalRecord'])->name('postal-records.create');
        Route::post('/postal-records', [FrontOfficeController::class, 'storePostalRecord'])->name('postal-records.store');
        Route::post('/postal-records/{id}/delete', [FrontOfficeController::class, 'deletePostalRecord'])->name('postal-records.delete');

        // 6. Gate Passes
        Route::get('/gate-passes', [FrontOfficeController::class, 'gatePasses'])->name('gate-passes');
        Route::get('/gate-passes/create', [FrontOfficeController::class, 'createGatePass'])->name('gate-passes.create');
        Route::post('/gate-passes', [FrontOfficeController::class, 'storeGatePass'])->name('gate-passes.store');
        Route::post('/gate-passes/{id}/status', [FrontOfficeController::class, 'updateGatePassStatus'])->name('gate-passes.status');
        Route::post('/gate-passes/{id}/delete', [FrontOfficeController::class, 'deleteGatePass'])->name('gate-passes.delete');

        // 7. Gate Control Terminal
        Route::get('/gate-passes/gate', [FrontOfficeController::class, 'gateTerminal'])->name('gate-terminal');

        // 8. Campus Workers
        Route::get('/campus-workers', [FrontOfficeController::class, 'campusWorkers'])->name('campus-workers');
        Route::get('/campus-workers/create', [FrontOfficeController::class, 'createCampusWorker'])->name('campus-workers.create');
        Route::post('/campus-workers', [FrontOfficeController::class, 'storeCampusWorker'])->name('campus-workers.store');
        Route::post('/campus-workers/{id}/toggle-state', [FrontOfficeController::class, 'toggleWorkerCampusState'])->name('campus-workers.toggle-state');
        Route::post('/campus-workers/{id}/delete', [FrontOfficeController::class, 'deleteCampusWorker'])->name('campus-workers.delete');
    });

    // School Website CMS
    Route::prefix('website')->name('website.')->group(function () {
        Route::get('/', [SchoolWebsiteController::class, 'index'])->name('index');
        Route::get('/pages', [SchoolWebsiteController::class, 'pages'])->name('pages');
        Route::get('/slides', [SchoolWebsiteController::class, 'slides'])->name('slides');
        Route::get('/facilities', [SchoolWebsiteController::class, 'facilities'])->name('facilities');
        Route::get('/testimonials', [SchoolWebsiteController::class, 'testimonials'])->name('testimonials');
        Route::get('/disclosure', [SchoolWebsiteController::class, 'disclosure'])->name('disclosure');
        // Content editor: every section of every public page (App\Support\SiteSchema)
        Route::get('/content/{page}', [SchoolWebsiteController::class, 'content'])->name('content');
        Route::post('/content/{page}/{section}', [SchoolWebsiteController::class, 'save'])->name('content.save');
        Route::post('/content/{page}/{section}/reset', [SchoolWebsiteController::class, 'reset'])->name('content.reset');
    });

    // =========================================================================
    // 🔥 COMPLETE LEAD MANAGEMENT SUITE (Exact match to demo)
    // =========================================================================
    Route::prefix('leads')->name('leads.')->group(function () {
        Route::get('/', [LeadController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [LeadController::class, 'dashboard'])->name('dashboard');
        Route::get('/board', [LeadController::class, 'board'])->name('board');
        Route::get('/list', [LeadController::class, 'list'])->name('list');
        Route::get('/tasks', [LeadController::class, 'tasks'])->name('tasks');
        Route::get('/settings', [LeadController::class, 'settings'])->name('settings');

        Route::post('/', [LeadController::class, 'store'])->name('store');
        Route::post('/{id}/stage', [LeadController::class, 'updateStage'])->name('stage.update');
        Route::post('/{id}/followup', [LeadController::class, 'storeFollowup'])->name('followup.store');
        Route::post('/{id}/delete', [LeadController::class, 'delete'])->name('delete');

        Route::post('/settings/stages', [LeadController::class, 'storeStage'])->name('settings.stages.store');
        Route::post('/settings/stages/{id}', [LeadController::class, 'updateStageSetting'])->name('settings.stages.update');
        Route::post('/settings/sources', [LeadController::class, 'storeSource'])->name('settings.sources.store');
    });

    // =========================================================================
    // 🔥 COMPLETE OFFLINE EXAMINATIONS SUITE (All 12+ Sub-Modules Exact Match)
    // =========================================================================
    Route::get('/exams-dashboard', [ExamController::class, 'dashboard'])->name('exams.dashboard');
    Route::get('/exams/dashboard', [ExamController::class, 'dashboard']); // alias

    // Manage Exams
    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/create', [ExamController::class, 'create'])->name('exams.create');
    Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
    Route::post('/exams/{id}/toggle-lock', [ExamController::class, 'toggleLock'])->name('exams.toggle-lock');
    Route::post('/exams/{id}/toggle-publish', [ExamController::class, 'togglePublish'])->name('exams.toggle-publish');
    Route::post('/exams/{id}/delete', [ExamController::class, 'destroy'])->name('exams.delete');

    // Consolidated Tabulation Sheet (Fill Mode + Print Register / Export) & Report Card Settings
    Route::get('/exams/broadsheet', [ExamController::class, 'broadsheet'])->name('exams.broadsheet');
    Route::get('/exams/broadsheet/export', [ExamController::class, 'exportBroadsheetCsv'])->name('exams.broadsheet.export');
    Route::get('/exams/tabulation', [ExamController::class, 'broadsheet'])->name('exams.tabulation');
    Route::post('/exams/tabulation/save', [ExamController::class, 'saveTabulation'])->name('exams.tabulation.save');
    Route::get('/exams/tabulation/export', [ExamController::class, 'exportBroadsheetCsv'])->name('exams.tabulation.export');
    Route::get('/exams/settings', [ExamController::class, 'settings'])->name('exams.settings');
    Route::post('/exams/settings', [ExamController::class, 'saveSettings'])->name('exams.settings.save');

    // Exam Types
    Route::get('/exam-types', [ExamController::class, 'examTypes'])->name('exams.types');
    Route::post('/exam-types', [ExamController::class, 'storeExamType'])->name('exams.types.store');
    Route::post('/exam-types/{id}/delete', [ExamController::class, 'destroyExamType'])->name('exams.types.delete');

    // Exam Schedule & Marks Setup
    Route::get('/exam-schedule', [ExamController::class, 'schedule'])->name('exams.schedule');
    Route::post('/exam-schedule', [ExamController::class, 'storeSchedule'])->name('exams.schedule.store');
    Route::post('/exam-schedule/{id}/delete', [ExamController::class, 'destroySchedule'])->name('exams.schedule.delete');

    // Enter Marks (+ PA Scaling & CSV Import/Export)
    Route::get('/exam-marks/entry', [ExamController::class, 'enterMarks'])->name('exams.marks.entry');
    Route::get('/enter-marks', [ExamController::class, 'enterMarks'])->name('exams.enter-marks'); // alias
    Route::post('/exam-marks/save', [ExamController::class, 'saveMarks'])->name('exams.marks.save');
    Route::post('/exam-marks/pull-periodic', [ExamController::class, 'pullPeriodicMarks'])->name('exams.marks.pull-periodic');
    Route::get('/exam-marks/template', [ExamController::class, 'downloadMarksTemplate'])->name('exams.marks.template');
    Route::post('/exam-marks/import', [ExamController::class, 'importMarksCsv'])->name('exams.marks.import');

    // Cocurricular Grades
    Route::get('/cocurricular-grades', [ExamController::class, 'cocurricularGrades'])->name('exams.cocurricular');
    Route::post('/cocurricular-grades/save', [ExamController::class, 'saveCocurricularGrades'])->name('exams.cocurricular.save');
    Route::post('/cocurricular-areas', [ExamController::class, 'storeCocurricularArea'])->name('exams.cocurricular.areas.store');
    Route::post('/cocurricular-areas/load-cbse', [ExamController::class, 'loadCbseCocurricularAreas'])->name('exams.cocurricular.areas.load-cbse');
    Route::post('/cocurricular-areas/{id}/delete', [ExamController::class, 'destroyCocurricularArea'])->name('exams.cocurricular.areas.delete');

    // Manage Grades
    Route::get('/grades', [ExamController::class, 'grades'])->name('exams.grades');
    Route::post('/grades', [ExamController::class, 'storeGrade'])->name('exams.grades.store');
    Route::post('/grades/{id}/delete', [ExamController::class, 'destroyGrade'])->name('exams.grades.delete');

    // Marksheets & Report Cards
    Route::get('/marksheet', [ExamController::class, 'marksheet'])->name('exams.marksheet.index');

    // Upload External Marksheets (Must come before {student_id} parameter)
    Route::get('/marksheet/upload', [ExamController::class, 'uploadMarksheet'])->name('exams.marksheet.upload');
    Route::post('/marksheet/upload', [ExamController::class, 'storeUploadedMarksheet'])->name('exams.marksheet.upload.store');
    Route::get('/marksheet/upload-list', [ExamController::class, 'uploadList'])->name('exams.marksheet.upload-list');
    Route::get('/marksheet/upload/{id}/download', [ExamController::class, 'downloadUpload'])->name('exams.marksheet.upload.download');
    Route::post('/marksheet/upload/{id}/toggle-publish', [ExamController::class, 'togglePublishUpload'])->name('exams.marksheet.upload.toggle');
    Route::post('/marksheet/upload/{id}/delete', [ExamController::class, 'destroyUpload'])->name('exams.marksheet.upload.delete');

    // Individual & Batch Printable + PDF Marksheets
    Route::get('/marksheet/print-all', [ExamController::class, 'showClassMarksheets'])->name('exams.marksheet.print-all');
    Route::get('/marksheet/pdf-all', [ExamController::class, 'downloadClassMarksheetsPdf'])->name('exams.marksheet.pdf-all');
    Route::get('/marksheet/{student_id}/pdf/{exam_id?}', [ExamController::class, 'downloadMarksheetPdf'])->where('student_id', '[0-9]+')->name('exams.marksheet.pdf');
    Route::get('/marksheet/{student_id}/{exam_id?}', [ExamController::class, 'showMarksheet'])->where('student_id', '[0-9]+')->name('exams.marksheet.show');
    Route::get('/exams/marksheet/{studentId}', [ExamController::class, 'showMarksheet'])->name('exams.marksheet'); // alias

    // Teacher Remarks on Report Card
    Route::get('/marksheet-remarks', [ExamController::class, 'marksheetRemarks'])->name('exams.marksheet.remarks');
    Route::post('/marksheet-remarks/ai-draft', [ExamController::class, 'aiDraftRemarks'])->name('exams.marksheet.remarks.ai-draft');
    Route::post('/marksheet-remarks/save', [ExamController::class, 'saveMarksheetRemarks'])->name('exams.marksheet.remarks.save');

    // Admit Cards (Hall Tickets)
    Route::get('/admit-cards', [ExamController::class, 'admitCards'])->name('exams.admit-cards');
    Route::get('/admit-cards/print-all', [ExamController::class, 'printClassAdmitCards'])->name('exams.admit-cards.print-all');
    Route::get('/admit-cards/print/{student_id}/{exam_id?}', [ExamController::class, 'printAdmitCard'])->where('student_id', '[0-9]+')->name('exams.admit-cards.print');

    // =========================================================================
    // 🔥 COMPLETE CBC ACADEMICS SUITE (Competency-Based Curriculum Exact Match)
    // =========================================================================
    Route::prefix('cbc')->name('cbc.')->group(function () {
        Route::get('/', [CbcAcademicsController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [CbcAcademicsController::class, 'dashboard'])->name('dashboard');

        // Strands & Learning Outcomes
        Route::get('/strands', [CbcAcademicsController::class, 'strands'])->name('strands');
        Route::post('/strands', [CbcAcademicsController::class, 'storeStrand'])->name('strands.store');
        Route::put('/strands/{id}', [CbcAcademicsController::class, 'updateStrand'])->name('strands.update');
        Route::delete('/strands/{id}', [CbcAcademicsController::class, 'destroyStrand'])->name('strands.destroy');
        Route::post('/outcomes', [CbcAcademicsController::class, 'storeOutcome'])->name('outcomes.store');
        Route::put('/outcomes/{id}', [CbcAcademicsController::class, 'updateOutcome'])->name('outcomes.update');
        Route::delete('/outcomes/{id}', [CbcAcademicsController::class, 'destroyOutcome'])->name('outcomes.destroy');

        // CBC Assessments
        Route::get('/assessments', [CbcAcademicsController::class, 'assessments'])->name('assessments');
        Route::post('/assessments', [CbcAcademicsController::class, 'storeAssessment'])->name('assessments.store');
        Route::put('/assessments/{id}', [CbcAcademicsController::class, 'updateAssessment'])->name('assessments.update');
        Route::delete('/assessments/{id}', [CbcAcademicsController::class, 'destroyAssessment'])->name('assessments.destroy');
        Route::post('/assessments/evaluate', [CbcAcademicsController::class, 'saveEvaluations'])->name('assessments.evaluate');

        // Core Competencies
        Route::get('/competencies', [CbcAcademicsController::class, 'competencies'])->name('competencies');
        Route::post('/competencies', [CbcAcademicsController::class, 'storeCompetency'])->name('competencies.store');
        Route::put('/competencies/{id}', [CbcAcademicsController::class, 'updateCompetency'])->name('competencies.update');
        Route::delete('/competencies/{id}', [CbcAcademicsController::class, 'destroyCompetency'])->name('competencies.destroy');

        // Senior Pathways & Tracks
        Route::get('/pathways', [CbcAcademicsController::class, 'pathways'])->name('pathways');
        Route::post('/pathways', [CbcAcademicsController::class, 'storePathway'])->name('pathways.store');
        Route::put('/pathways/{id}', [CbcAcademicsController::class, 'updatePathway'])->name('pathways.update');
        Route::delete('/pathways/{id}', [CbcAcademicsController::class, 'destroyPathway'])->name('pathways.destroy');
        Route::post('/tracks', [CbcAcademicsController::class, 'storeTrack'])->name('tracks.store');
        Route::put('/tracks/{id}', [CbcAcademicsController::class, 'updateTrack'])->name('tracks.update');
        Route::delete('/tracks/{id}', [CbcAcademicsController::class, 'destroyTrack'])->name('tracks.destroy');

        // CBC Reports & Holistic Analytics
        Route::get('/cbcreports', [CbcAcademicsController::class, 'reports'])->name('reports');
        Route::get('/reports', [CbcAcademicsController::class, 'reports']); // alias
        Route::get('/reports/student/{id}', [CbcAcademicsController::class, 'showStudentReport'])->name('reports.student');

        // The teacher's screen behind the card: core competency observations and the
        // holistic summary that Part II and the summary box print.
        Route::get('/reports/profile/{id}', [CbcAcademicsController::class, 'studentProfile'])->name('reports.profile');
        Route::post('/reports/profile/{id}/observations', [CbcAcademicsController::class, 'saveObservations'])->name('reports.observations');
        Route::post('/reports/profile/{id}/summary', [CbcAcademicsController::class, 'saveSummary'])->name('reports.summary');
    });
    // =========================================================================
    // 🔥 COMPLETE ONLINE EXAMINATIONS SUITE (CBT, Question Bank, Online Exams)
    // =========================================================================
    Route::prefix('online-exam')->name('online-exams.')->group(function () {
        Route::get('/', [OnlineExamController::class, 'dashboard'])->name('index');
        Route::get('/dashboard', [OnlineExamController::class, 'dashboard'])->name('dashboard');
        
        // Manage Online Exams
        Route::get('/manage-exams', [OnlineExamController::class, 'manageExams'])->name('manage');
        Route::post('/manage-exams', [OnlineExamController::class, 'storeExam'])->name('store');
        Route::match(['post', 'delete'], '/manage-exams/{id}/delete', [OnlineExamController::class, 'destroyExam'])->name('destroy');
        
        // Online Exam Paper Builder
        Route::get('/builder/{id}', [OnlineExamController::class, 'builder'])->name('builder');
        Route::post('/builder/{id}/questions', [OnlineExamController::class, 'addQuestionToExam'])->name('builder.add-question');
        Route::match(['post', 'delete'], '/builder/{examId}/questions/{questionId}/remove', [OnlineExamController::class, 'removeQuestionFromExam'])->name('builder.remove-question');
        
        // Question Bank Master
        Route::get('/question-bank', [OnlineExamController::class, 'questionBank'])->name('question-bank');
        Route::get('/question-bank/create', [OnlineExamController::class, 'createQuestion'])->name('question-bank.create');
        Route::post('/question-bank/ai-generate', [OnlineExamController::class, 'aiGenerateQuestions'])->name('question-bank.ai-generate');
        Route::post('/question-bank/ai-store-batch', [OnlineExamController::class, 'aiStoreQuestionsBatch'])->name('question-bank.ai-store-batch');
        Route::post('/question-bank', [OnlineExamController::class, 'storeQuestion'])->name('question-bank.store');
        Route::match(['post', 'delete'], '/question-bank/{id}/delete', [OnlineExamController::class, 'destroyQuestion'])->name('question-bank.destroy');
        Route::get('/question-bank/bulk-upload', [OnlineExamController::class, 'bulkUpload'])->name('question-bank.bulk-upload');
        Route::post('/question-bank/bulk-upload', [OnlineExamController::class, 'processBulkUpload'])->name('question-bank.bulk-upload.process');
        
        // Chapters & Topics
        Route::get('/question-topics', [OnlineExamController::class, 'questionTopics'])->name('question-topics');
        Route::post('/question-topics', [OnlineExamController::class, 'storeTopic'])->name('question-topics.store');
        Route::match(['post', 'delete'], '/question-topics/{id}/delete', [OnlineExamController::class, 'destroyTopic'])->name('question-topics.destroy');
        
        // Results & Evaluation
        Route::get('/manage-exams/{id}/results', [OnlineExamController::class, 'results'])->name('results');
        Route::get('/manage-exams/{examId}/results/{attemptId}', [OnlineExamController::class, 'showAnswerSheet'])->name('answer-sheet');
        
        // Student CBT Online Exam Simulator
        Route::get('/take/{id}', [OnlineExamController::class, 'takeExam'])->name('take');
        Route::post('/take/{id}/submit', [OnlineExamController::class, 'submitExam'])->name('submit');
    });
    Route::get('/online-exams', [OnlineExamController::class, 'dashboard']); // alias
    // Both of these named ModulesController methods that do not exist. They now reach the
    // real screens, the same way /hostel below reaches HostelController.
    //
    // /surveys genuinely 500'd: the survey module is mounted on the singular /school/survey,
    // and nothing else claimed this plural URL. /osm did not, because the osm group further
    // down registered '/' on the same URI and, being later, replaced this route outright —
    // name included — which is what hid the dead reference. That duplicate is now gone.
    Route::get('/osm', [OsmController::class, 'dashboard'])->name('osm.index');
    Route::get('/surveys', [SurveyController::class, 'index'])->name('surveys.index');
    Route::get('/library', [ModulesController::class, 'library'])->name('library.index');
    // '/transport' and '/hostel' are declared by the real TransportController and
    // HostelController groups below, which already serve these URLs; the aliases
    // that used to sit here were silently discarded as duplicates.
    Route::get('/cctv', [ModulesController::class, 'cctv'])->name('cctv.index');
    Route::get('/certificates', [ModulesController::class, 'certificates'])->name('certificates.index');
    Route::get('/id-cards', [ModulesController::class, 'idCards'])->name('id-cards.index');

    // =========================================================================
    // 🔥 COMPLETE STUDENT INFORMATION SYSTEM (12 Sub-Modules Exact Match)
    // =========================================================================
    Route::get('/student-dashboard', [StudentController::class, 'dashboard'])->name('students.dashboard');
    Route::get('/students/create', [StudentController::class, 'create'])->name('students.create');
    Route::post('/students', [StudentController::class, 'store'])->name('students.store');
    Route::get('/students/generate-numbers', [StudentController::class, 'generateNumbers'])->name('students.generate-numbers');
    Route::get('/students/field-check', [StudentController::class, 'fieldCheck'])->name('students.field-check');
    Route::get('/search-parents', [StudentController::class, 'searchParents'])->name('students.search-parents');
    Route::delete('/students/documents/{id}', [StudentController::class, 'deleteDocument'])->name('students.delete-document');
    Route::get('/students/documents/{id}/download', [StudentController::class, 'downloadDocument'])->name('students.download-document');
    Route::get('/students', [StudentController::class, 'index'])->name('students.index');
    Route::get('/students-face-search', [StudentController::class, 'faceSearch'])->name('students.face-search');
    Route::get('/parents', [StudentController::class, 'parents'])->name('students.parents');
    Route::get('/student-attendance', [StudentController::class, 'attendance'])->name('students.attendance');
    Route::post('/student-attendance', [StudentController::class, 'markAttendance'])->name('students.attendance.store');
    Route::get('/student-behavior', [StudentController::class, 'behaviorRecords'])->name('students.behavior');
    Route::post('/student-behavior', [StudentController::class, 'storeBehavior'])->name('students.behavior.store');
    Route::get('/student-houses', [StudentController::class, 'houses'])->name('students.houses');
    Route::post('/student-houses', [StudentController::class, 'storeHouse'])->name('students.houses.store');
    Route::get('/student-categories', [StudentController::class, 'categories'])->name('students.categories');
    Route::post('/student-categories', [StudentController::class, 'storeCategory'])->name('students.categories.store');
    Route::get('/student-exits', [StudentController::class, 'exits'])->name('students.exits');
    Route::post('/student-exits', [StudentController::class, 'storeExit'])->name('students.exits.store');
    Route::get('/student-exits/{id}/print', [StudentController::class, 'printExitTc'])->whereNumber('id')->name('students.exits.print');
    Route::get('/student-health', [StudentController::class, 'health'])->name('students.health');
    Route::post('/student-health', [StudentController::class, 'updateHealth'])->name('students.health.update');
    Route::get('/students-recycle-bin', [StudentController::class, 'recycleBin'])->name('students.recycle-bin');
    Route::get('/student-portal-requests', [StudentController::class, 'portalRequests'])->name('students.portal-requests');
    Route::post('/student-leave-requests/{id}/review', [StudentController::class, 'reviewLeaveRequest'])->where('id', '[0-9]+')->name('students.leave-requests.review');
    Route::post('/student-profile-requests/{id}/review', [StudentController::class, 'reviewProfileRequest'])->where('id', '[0-9]+')->name('students.profile-requests.review');
    Route::post('/student-homework-submissions/{id}/grade', [StudentController::class, 'gradeHomeworkSubmission'])->where('id', '[0-9]+')->name('students.homework.grade');
    Route::post('/students/portal-accounts/bulk', [StudentController::class, 'bulkProvisionPortalAccounts'])->name('students.portal-account.bulk');
    Route::post('/students/{id}/portal-account', [StudentController::class, 'provisionPortalAccount'])->where('id', '[0-9]+')->name('students.portal-account.provision');
    Route::post('/parents/portal-accounts/bulk', [StudentController::class, 'bulkProvisionParentAccounts'])->name('students.parent-account.bulk');
    Route::post('/parents/{id}/portal-account', [StudentController::class, 'provisionParentAccount'])->where('id', '[0-9]+')->name('students.parent-account.provision');
    Route::post('/parents/{id}/portal-account/toggle-status', [StudentController::class, 'toggleParentAccountStatus'])->where('id', '[0-9]+')->name('students.parent-account.toggle-status');
    Route::post('/students/{id}/restore', [StudentController::class, 'restore'])->name('students.restore');
    Route::get('/students/{id}', [StudentController::class, 'show'])->name('students.show');
    Route::get('/students/{id}/edit', [StudentController::class, 'edit'])->name('students.edit');
    Route::put('/students/{id}', [StudentController::class, 'update'])->name('students.update');
    Route::post('/students/{id}/quick-photo', [StudentController::class, 'updateQuickPhoto'])->name('students.quick-photo');
    Route::delete('/students/{id}', [StudentController::class, 'destroy'])->name('students.destroy');

    // Attendance Management
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');

    // =========================================================================
    // 🔥 COMPLETE HUMAN RESOURCE (HR & STAFF MANAGEMENT SUITE)
    // =========================================================================
    // 1. Staff Directory & Profile
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::get('/teachers', [StaffController::class, 'teachers'])->name('staff.teachers');
    Route::get('/teachers/create', [StaffController::class, 'createTeacher'])->name('staff.teachers.create');
    Route::post('/teachers', [StaffController::class, 'storeTeacher'])->name('staff.teachers.store');
    Route::get('/staff/{id}/edit', [StaffController::class, 'edit'])->whereNumber('id')->name('staff.edit');
    Route::post('/staff/{id}', [StaffController::class, 'update'])->whereNumber('id')->name('staff.update');

    // 2. Staff Attendance
    Route::get('/staff-attendance', [StaffController::class, 'attendance'])->name('staff.attendance');
    Route::post('/staff-attendance', [StaffController::class, 'storeAttendance'])->name('staff.attendance.store');

    // 3. Payroll Management
    Route::get('/payroll', [StaffController::class, 'payroll'])->name('staff.payroll');
    Route::post('/payroll/generate', [StaffController::class, 'generatePayroll'])->name('staff.payroll.generate');
    Route::post('/payroll/{id}/toggle', [StaffController::class, 'togglePayrollStatus'])->name('staff.payroll.toggle');

    // 4. Set Salary
    Route::get('/staff-salary', [StaffController::class, 'staffSalary'])->name('staff.salary');
    Route::post('/staff-salary/{id}', [StaffController::class, 'updateStaffSalary'])->name('staff.salary.update');

    // 5. Salary Templates
    Route::get('/salary-templates', [StaffController::class, 'salaryTemplates'])->name('staff.salary-templates');
    Route::post('/salary-templates', [StaffController::class, 'storeSalaryTemplate'])->name('staff.salary-templates.store');
    Route::match(['post', 'delete'], '/salary-templates/{id}/delete', [StaffController::class, 'destroySalaryTemplate'])->name('staff.salary-templates.destroy');

    // 6. Approve Leave
    Route::get('/approve-leave', [StaffController::class, 'approveLeave'])->name('staff.approve-leave');
    Route::post('/approve-leave/{id}', [StaffController::class, 'updateLeaveStatus'])->name('staff.approve-leave.update');

    // 7. Leave Types
    Route::get('/leave-types', [StaffController::class, 'leaveTypes'])->name('staff.leave-types');
    Route::post('/leave-types', [StaffController::class, 'storeLeaveType'])->name('staff.leave-types.store');
    Route::match(['post', 'delete'], '/leave-types/{id}/delete', [StaffController::class, 'destroyLeaveType'])->name('staff.leave-types.destroy');

    // 8. Departments
    Route::get('/departments', [StaffController::class, 'departments'])->name('staff.departments');
    Route::post('/departments', [StaffController::class, 'storeDepartment'])->name('staff.departments.store');
    Route::match(['post', 'delete'], '/departments/{id}/delete', [StaffController::class, 'destroyDepartment'])->name('staff.departments.destroy');

    // 9. Designations
    Route::get('/designations', [StaffController::class, 'designations'])->name('staff.designations');
    Route::post('/designations', [StaffController::class, 'storeDesignation'])->name('staff.designations.store');
    Route::match(['post', 'delete'], '/designations/{id}/delete', [StaffController::class, 'destroyDesignation'])->name('staff.designations.destroy');

    // 10. Staff Loans
    Route::get('/loans', [StaffController::class, 'loans'])->name('staff.loans');
    Route::post('/loans', [StaffController::class, 'storeLoan'])->name('staff.loans.store');
    Route::post('/loans/{id}/repay', [StaffController::class, 'repayLoan'])->name('staff.loans.repay');

    // 11. Staff ID Card
    Route::get('/staff-id-card', [StaffController::class, 'idCards'])->name('staff.id-card');

    // ==========================================
    // PTM MEETINGS (PARENT-TEACHER CONFERENCES)
    // ==========================================
    Route::prefix('ptm')->group(function () {
        Route::get('/', function () { return redirect()->route('ptm.dashboard'); });
        Route::get('/dashboard', [PtmController::class, 'dashboard'])->name('ptm.dashboard');
        Route::get('/meetings', [PtmController::class, 'meetings'])->name('ptm.meetings');
        Route::get('/meetings/create', [PtmController::class, 'create'])->name('ptm.meetings.create');
        Route::post('/meetings', [PtmController::class, 'store'])->name('ptm.meetings.store');
        Route::get('/meetings/{id}', [PtmController::class, 'show'])->name('ptm.meetings.show');
        Route::get('/meetings/{id}/edit', [PtmController::class, 'edit'])->name('ptm.meetings.edit');
        Route::match(['post', 'put'], '/meetings/{id}', [PtmController::class, 'update'])->name('ptm.meetings.update');
        Route::match(['post', 'delete'], '/meetings/{id}/delete', [PtmController::class, 'destroy'])->name('ptm.meetings.destroy');
        Route::post('/meetings/{id}/notify', [PtmController::class, 'notifyMeeting'])->name('ptm.meetings.notify');

        // Attendance & Remarks Matrix
        Route::get('/record', [PtmController::class, 'recordIndex'])->name('ptm.record');
        Route::get('/meetings/{id}/record', [PtmController::class, 'record'])->name('ptm.meetings.record');
        Route::post('/meetings/{id}/record', [PtmController::class, 'saveRecord'])->name('ptm.meetings.save-record');

        // Follow-ups & Action Items
        Route::get('/followups', [PtmController::class, 'followups'])->name('ptm.followups');
        Route::post('/followups', [PtmController::class, 'storeFollowup'])->name('ptm.followups.store');
        Route::match(['post', 'put'], '/followups/{id}', [PtmController::class, 'updateFollowup'])->name('ptm.followups.update');
        Route::match(['post', 'delete'], '/followups/{id}/delete', [PtmController::class, 'destroyFollowup'])->name('ptm.followups.destroy');

        // Reports & Guides
        Route::get('/reports', [PtmController::class, 'reports'])->name('ptm.reports');
        Route::get('/guide', [PtmController::class, 'guide'])->name('ptm.guide');
    });

    // ==========================================
    // LESSON PLANNER MODULE
    // ==========================================
    Route::prefix('lesson-plans')->group(function () {
        Route::get('/', function () { return redirect()->route('lesson-plans.dashboard'); });
        Route::get('/dashboard', [LessonPlannerController::class, 'dashboard'])->name('lesson-plans.dashboard');
        Route::get('/plans', [LessonPlannerController::class, 'plans'])->name('lesson-plans.plans');
        Route::get('/plans/create', [LessonPlannerController::class, 'create'])->name('lesson-plans.plans.create');
        Route::post('/plans/ai-generate', [LessonPlannerController::class, 'aiGenerate'])->name('lesson-plans.plans.ai-generate');
        Route::post('/plans', [LessonPlannerController::class, 'store'])->name('lesson-plans.plans.store');
        Route::get('/plans/{id}', [LessonPlannerController::class, 'show'])->name('lesson-plans.plans.show');
        Route::get('/plans/{id}/edit', [LessonPlannerController::class, 'edit'])->name('lesson-plans.plans.edit');
        Route::match(['post', 'put'], '/plans/{id}', [LessonPlannerController::class, 'update'])->name('lesson-plans.plans.update');
        Route::match(['post', 'delete'], '/plans/{id}/delete', [LessonPlannerController::class, 'destroy'])->name('lesson-plans.plans.destroy');
        Route::post('/plans/{id}/clone', [LessonPlannerController::class, 'clonePlan'])->name('lesson-plans.plans.clone');
        Route::post('/plans/{id}/submit', [LessonPlannerController::class, 'submitForReview'])->name('lesson-plans.plans.submit');

        // Review & Approvals
        Route::get('/review', [LessonPlannerController::class, 'reviewIndex'])->name('lesson-plans.review');
        Route::post('/review/{id}', [LessonPlannerController::class, 'reviewAction'])->name('lesson-plans.review.action');
        Route::get('/approvals', [LessonPlannerController::class, 'approvalsIndex'])->name('lesson-plans.approvals');
        Route::post('/approvals/bulk', [LessonPlannerController::class, 'bulkApprove'])->name('lesson-plans.approvals.bulk');
        Route::post('/approvals/{id}', [LessonPlannerController::class, 'approvePlan'])->name('lesson-plans.approvals.approve');

        // Coverage Tracker
        Route::get('/coverage', [LessonPlannerController::class, 'coverageIndex'])->name('lesson-plans.coverage');
        Route::get('/coverage/{id}', [LessonPlannerController::class, 'coverageDetail'])->name('lesson-plans.coverage.detail');
        Route::match(['post', 'put'], '/coverage/{id}', [LessonPlannerController::class, 'saveCoverage'])->name('lesson-plans.coverage.save');

        // Reports, Settings & Guide
        Route::get('/reports', [LessonPlannerController::class, 'reports'])->name('lesson-plans.reports');
        Route::get('/settings', [LessonPlannerController::class, 'settings'])->name('lesson-plans.settings');
        Route::match(['post', 'put'], '/settings', [LessonPlannerController::class, 'updateSettings'])->name('lesson-plans.settings.update');
        Route::post('/settings/department-heads', [LessonPlannerController::class, 'assignDepartmentHead'])->name('lesson-plans.settings.dept-heads');
        Route::get('/guide', [LessonPlannerController::class, 'guide'])->name('lesson-plans.guide');
    });

    // ==========================================
    // 🔥 OSM MODULE (ON-SCREEN MARKING & DIGITAL EVALUATION)
    // ==========================================
    Route::prefix('osm')->group(function () {
        // A 'GET /' used to sit here redirecting to osm.dashboard. It was the same URI as
        // the osm.index alias above and, being registered later, replaced it outright —
        // name and all — which is what kept that alias's reference to a non-existent
        // controller method from ever surfacing. The alias serves /school/osm now, so
        // nothing declares this URI twice. Do not re-add it.
        Route::get('/dashboard', [OsmController::class, 'dashboard'])->name('osm.dashboard');
        
        // Sessions
        Route::get('/sessions', [OsmController::class, 'sessions'])->name('osm.sessions');
        Route::get('/sessions/create', [OsmController::class, 'createSession'])->name('osm.sessions.create');
        Route::post('/sessions', [OsmController::class, 'storeSession'])->name('osm.sessions.store');
        Route::get('/sessions/{id}', [OsmController::class, 'showSession'])->name('osm.sessions.show');
        Route::get('/sessions/{id}/edit', [OsmController::class, 'editSession'])->name('osm.sessions.edit');
        Route::match(['post', 'put'], '/sessions/{id}', [OsmController::class, 'updateSession'])->name('osm.sessions.update');
        Route::match(['post', 'delete'], '/sessions/{id}/delete', [OsmController::class, 'destroySession'])->name('osm.sessions.destroy');

        // Session Workbench Actions
        Route::post('/sessions/{id}/questions', [OsmController::class, 'saveQuestions'])->name('osm.sessions.questions');
        Route::post('/sessions/{id}/upload-sheets', [OsmController::class, 'uploadSheets'])->name('osm.sessions.upload');
        Route::post('/sessions/{id}/assign-evaluators', [OsmController::class, 'assignEvaluators'])->name('osm.sessions.assign');

        // Evaluator Workbench & Canvas
        Route::get('/evaluate', [OsmController::class, 'evaluateIndex'])->name('osm.evaluate');
        Route::get('/evaluate/{paperId}', [OsmController::class, 'evaluateCanvas'])->name('osm.evaluate.canvas');
        Route::post('/evaluate/{paperId}/score-question', [OsmController::class, 'scoreQuestion'])->name('osm.evaluate.score');
        Route::post('/evaluate/{paperId}/annotations', [OsmController::class, 'saveAnnotations'])->name('osm.evaluate.annotations');
        Route::post('/evaluate/{paperId}/finish', [OsmController::class, 'finishPaper'])->name('osm.evaluate.finish');
        Route::post('/evaluate/{paperId}/reject', [OsmController::class, 'rejectPaper'])->name('osm.evaluate.reject');

        // Moderation
        Route::get('/moderation', [OsmController::class, 'moderation'])->name('osm.moderation');
        Route::post('/moderation/{paperId}', [OsmController::class, 'saveModeration'])->name('osm.moderation.save');

        // Reports & Analytics
        Route::get('/reports', [OsmController::class, 'reports'])->name('osm.reports');
        Route::get('/reports/analytics/{id}', [OsmController::class, 'reportsAnalytics'])->name('osm.reports.analytics');
        Route::get('/reports/evaluator/{id}', [OsmController::class, 'reportsEvaluator'])->name('osm.reports.evaluator');

        // Operational Guide
        Route::get('/guide', [OsmController::class, 'guide'])->name('osm.guide');
    });

    // ==========================================
    // 🔥 QR CODE ATTENDANCE MODULE
    // ==========================================
    Route::prefix('qr-attendance')->group(function () {
        Route::get('/', [QrAttendanceController::class, 'scanner'])->name('qr-attendance.scanner');
        Route::post('/resolve', [QrAttendanceController::class, 'resolve'])->name('qr-attendance.resolve');
        Route::post('/punch', [QrAttendanceController::class, 'punch'])->name('qr-attendance.punch');
        Route::get('/status', [QrAttendanceController::class, 'status'])->name('qr-attendance.status');
        Route::get('/settings', [QrAttendanceController::class, 'settings'])->name('qr-attendance.settings');
        Route::post('/settings', [QrAttendanceController::class, 'saveSettings'])->name('qr-attendance.settings.save');
        Route::get('/report', [QrAttendanceController::class, 'report'])->name('qr-attendance.report');
        Route::get('/report/export', [QrAttendanceController::class, 'exportReport'])->name('qr-attendance.report.export');
        Route::get('/audit', [QrAttendanceController::class, 'audit'])->name('qr-attendance.audit');
        Route::get('/audit/export', [QrAttendanceController::class, 'exportAudit'])->name('qr-attendance.audit.export');
        Route::post('/audit/purge', [QrAttendanceController::class, 'purgeAudit'])->name('qr-attendance.audit.purge');
        Route::post('/audit/wipe', [QrAttendanceController::class, 'wipeAudit'])->name('qr-attendance.audit.wipe');
    });

    // ==========================================
    // 🔏 BIOMETRIC DEVICES MODULE (Exact match to live demo)
    // ==========================================
    Route::prefix('biometric')->group(function () {
        Route::get('/devices', [BiometricDeviceController::class, 'index'])->name('biometric.devices');
        Route::get('/devices/create', [BiometricDeviceController::class, 'create'])->name('biometric.devices.create');
        Route::post('/devices', [BiometricDeviceController::class, 'store'])->name('biometric.devices.store');
        Route::get('/devices/{id}/edit', [BiometricDeviceController::class, 'edit'])->name('biometric.devices.edit');
        Route::put('/devices/{id}', [BiometricDeviceController::class, 'update'])->name('biometric.devices.update');
        Route::delete('/devices/{id}', [BiometricDeviceController::class, 'destroy'])->name('biometric.devices.destroy');
        Route::get('/devices/{id}/control-panel', [BiometricDeviceController::class, 'controlPanel'])->name('biometric.devices.control-panel');
        Route::post('/devices/{id}/command', [BiometricDeviceController::class, 'executeCommand'])->name('biometric.devices.command');
        Route::post('/devices/{id}/ping', [BiometricDeviceController::class, 'ping'])->name('biometric.devices.ping');
        Route::post('/devices/{id}/templates/import', [BiometricDeviceController::class, 'importTemplates'])->name('biometric.devices.templates.import');
        Route::get('/devices/{id}/templates/export', [BiometricDeviceController::class, 'exportTemplates'])->name('biometric.devices.templates.export');

        // Logs & Monitoring
        Route::get('/logs', [BiometricDeviceController::class, 'logs'])->name('biometric.logs');
        Route::get('/logs/export', [BiometricDeviceController::class, 'exportLogs'])->name('biometric.logs.export');
        Route::get('/monitoring-logs', [BiometricDeviceController::class, 'monitoringLogs'])->name('biometric.monitoring-logs');
        Route::get('/system-logs', [BiometricDeviceController::class, 'systemLogs'])->name('biometric.system-logs');

        // API Playground & Readiness
        Route::get('/playground', [BiometricDeviceController::class, 'playground'])->name('biometric.playground');
        Route::post('/playground/push', [BiometricDeviceController::class, 'simulatePush'])->name('biometric.playground.push');
        Route::get('/readiness', [BiometricDeviceController::class, 'readiness'])->name('biometric.readiness');
    });

    // Backward compatibility
    Route::get('/devices', [BiometricDeviceController::class, 'index'])->name('management.devices');

    // ==========================================
    // 📋 CLASSROOM ASSESSMENT MODULE (Exact match to demo)
    // ==========================================
    Route::prefix('assessment')->group(function () {
        Route::get('/dashboard', [AssessmentController::class, 'dashboard'])->name('assessment.dashboard');
        Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessment.assessments');
        Route::get('/assessments/create', [AssessmentController::class, 'create'])->name('assessment.assessments.create');
        Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessment.assessments.store');
        Route::get('/assessments/{id}', [AssessmentController::class, 'show'])->name('assessment.assessments.show');
        Route::get('/assessments/{id}/edit', [AssessmentController::class, 'edit'])->name('assessment.assessments.edit');
        Route::put('/assessments/{id}', [AssessmentController::class, 'update'])->name('assessment.assessments.update');
        Route::match(['post', 'delete'], '/assessments/{id}', [AssessmentController::class, 'destroy'])->name('assessment.assessments.destroy');

        // Sittings / Occurrences & Mark Entry
        Route::get('/occurrences/{id}/marks', [AssessmentController::class, 'marksEntry'])->name('assessment.occurrences.marks');
        Route::post('/occurrences/{id}/marks', [AssessmentController::class, 'saveMarks'])->name('assessment.occurrences.marks.save');
        Route::post('/occurrences/{id}/publish', [AssessmentController::class, 'publishOccurrence'])->name('assessment.occurrences.publish');
        Route::get('/occurrences/{id}/marksheet', [AssessmentController::class, 'marksheet'])->name('assessment.occurrences.marksheet');

        // Guide & Reports
        Route::get('/guide', [AssessmentController::class, 'guide'])->name('assessment.guide');
        Route::get('/reports', [AssessmentController::class, 'reports'])->name('assessment.reports');
        Route::get('/reports/ranking', [AssessmentController::class, 'ranking'])->name('assessment.reports.ranking');
        Route::get('/reports/student', [AssessmentController::class, 'studentReport'])->name('assessment.reports.student');
    });

    // Backward compatibility for assessments.index
    Route::get('/assessments-hub', [AssessmentController::class, 'dashboard'])->name('assessments.index');

    // ==========================================
    // 🗳️ SURVEYS & FEEDBACK MODULE (Exact match to demo)
    // ==========================================
    Route::prefix('survey')->group(function () {
        Route::get('/dashboard', [SurveyController::class, 'dashboard'])->name('survey.dashboard');
        Route::get('/', [SurveyController::class, 'index'])->name('survey.index');
        Route::get('/mine', [SurveyController::class, 'mine'])->name('survey.mine');
        Route::get('/templates', [SurveyController::class, 'templates'])->name('survey.templates');
        Route::post('/templates/{key}/use', [SurveyController::class, 'useTemplate'])->name('survey.templates.use');
        Route::get('/create', [SurveyController::class, 'create'])->name('survey.create');
        Route::post('/', [SurveyController::class, 'store'])->name('survey.store');
        Route::get('/guide', [SurveyController::class, 'guide'])->name('survey.guide');
        Route::get('/r/{token}', [SurveyController::class, 'respondView'])->name('survey.respond');
        Route::post('/r/{token}', [SurveyController::class, 'submitResponse'])->name('survey.respond.submit');

        Route::get('/{id}', [SurveyController::class, 'show'])->name('survey.show')->whereNumber('id');
        Route::get('/{id}/edit', [SurveyController::class, 'edit'])->name('survey.edit')->whereNumber('id');
        Route::put('/{id}', [SurveyController::class, 'update'])->name('survey.update')->whereNumber('id');
        Route::match(['post', 'delete'], '/{id}', [SurveyController::class, 'destroy'])->name('survey.destroy')->whereNumber('id');
        Route::post('/{id}/publish', [SurveyController::class, 'publish'])->name('survey.publish')->whereNumber('id');
        Route::post('/{id}/close', [SurveyController::class, 'close'])->name('survey.close')->whereNumber('id');
        Route::get('/{id}/report', [SurveyController::class, 'report'])->name('survey.report')->whereNumber('id');
        Route::post('/{id}/report/ai-summarize', [SurveyController::class, 'aiSummarize'])->name('survey.report.ai-summarize')->whereNumber('id');
        Route::post('/{id}/report/publish', [SurveyController::class, 'publishReport'])->name('survey.report.publish')->whereNumber('id');
        Route::get('/{id}/report/export', [SurveyController::class, 'exportCsv'])->name('survey.report.export')->whereNumber('id');
    });

    // Feedback Triage
    Route::prefix('feedback')->group(function () {
        Route::get('/', [SurveyController::class, 'triageIndex'])->name('feedback.index');
        Route::get('/{id}', [SurveyController::class, 'triageShow'])->name('feedback.show');
        Route::put('/{id}', [SurveyController::class, 'triageUpdate'])->name('feedback.update');
        Route::match(['post', 'delete'], '/{id}', [SurveyController::class, 'triageDestroy'])->name('feedback.destroy');
    });

    // ==========================================
    // 🛡️ COMPLIANCE & GOVERNANCE MODULE (Exact match to demo)
    // ==========================================
    Route::prefix('compliance')->group(function () {
        Route::get('/', [ComplianceController::class, 'overview'])->name('compliance.overview');
        Route::get('/profile', [ComplianceController::class, 'profile'])->name('compliance.profile');
        Route::match(['post', 'put'], '/profile', [ComplianceController::class, 'updateProfile'])->name('compliance.profile.update');

        Route::get('/packs', [ComplianceController::class, 'packs'])->name('compliance.packs');
        Route::post('/packs/install', [ComplianceController::class, 'installPack'])->name('compliance.packs.install');
        Route::post('/packs/uninstall', [ComplianceController::class, 'uninstallPack'])->name('compliance.packs.uninstall');
        Route::post('/packs/primary', [ComplianceController::class, 'makePrimaryPack'])->name('compliance.packs.primary');

        Route::get('/fields', [ComplianceController::class, 'fields'])->name('compliance.fields');
        Route::post('/fields', [ComplianceController::class, 'updateFields'])->name('compliance.fields.update');

        Route::get('/documents', [ComplianceController::class, 'documents'])->name('compliance.documents');
        Route::post('/documents', [ComplianceController::class, 'storeDocument'])->name('compliance.documents.store');
        Route::get('/documents/{id}/download', [ComplianceController::class, 'downloadDocument'])->whereNumber('id')->name('compliance.documents.download');
        Route::match(['post', 'delete'], '/documents/{id}', [ComplianceController::class, 'destroyDocument'])->name('compliance.documents.destroy');

        Route::get('/checklist', [ComplianceController::class, 'checklist'])->name('compliance.checklist');
        Route::get('/records', [ComplianceController::class, 'records'])->name('compliance.records');

        Route::get('/validator', [ComplianceController::class, 'validator'])->name('compliance.validator');
        Route::post('/validator/run', [ComplianceController::class, 'runValidator'])->name('compliance.validator.run');
        Route::post('/validator/waive', [ComplianceController::class, 'waiveFinding'])->name('compliance.validator.waive');
        Route::get('/validator/export', [ComplianceController::class, 'exportWorklist'])->name('compliance.validator.export');

        Route::get('/reports', [ComplianceController::class, 'reports'])->name('compliance.reports');
        Route::get('/reports/{type}/export', [ComplianceController::class, 'exportReport'])->name('compliance.reports.export');

        Route::get('/inspections', [ComplianceController::class, 'inspections'])->name('compliance.inspections');
        Route::match(['post', 'put'], '/inspections', [ComplianceController::class, 'saveInspections'])->name('compliance.inspections.save');

        Route::get('/calendar', [ComplianceController::class, 'calendar'])->name('compliance.calendar');

        // ==========================================
        // 🔒 SECURITY, PRIVACY & REGULATORY (DPDP Act 2023 & GDPR)
        // ==========================================
        Route::get('/privacy', [PrivacyComplianceController::class, 'notice'])->name('compliance.privacy.notice');
        Route::get('/privacy/consents/{student_id}', [PrivacyComplianceController::class, 'consents'])->name('compliance.privacy.consents');
        Route::post('/privacy/consents/{student_id}', [PrivacyComplianceController::class, 'updateConsent'])->name('compliance.privacy.consents.update');
        Route::get('/privacy/export/{student_id}', [PrivacyComplianceController::class, 'export'])->name('compliance.privacy.export');
        Route::post('/privacy/anonymize/{student_id}', [PrivacyComplianceController::class, 'anonymize'])->name('compliance.privacy.anonymize');
        Route::get('/privacy/grievances', [PrivacyComplianceController::class, 'grievances'])->name('compliance.privacy.grievances');
        Route::post('/privacy/grievances', [PrivacyComplianceController::class, 'submitGrievance'])->name('compliance.privacy.grievances.submit');
        Route::post('/privacy/grievances/{id}/resolve', [PrivacyComplianceController::class, 'resolveGrievance'])->name('compliance.privacy.grievances.resolve');
    });

    // Public / Student Portal Privacy Aliases
    Route::get('/privacy-notice', [PrivacyComplianceController::class, 'notice'])->name('privacy.notice');
    Route::get('/students/{id}/privacy-export', [PrivacyComplianceController::class, 'export'])->name('students.privacy.export');
    Route::get('/students/{id}/privacy-consents', [PrivacyComplianceController::class, 'consents'])->name('students.privacy.consents');

    // Holistic Progress Card (HPC) Routes
    Route::prefix('hpc')->group(function () {
        // Dashboard
        Route::get('/dashboard', [HpcController::class, 'dashboard'])->name('hpc.dashboard');

        // Activities
        Route::get('/activities', [HpcController::class, 'activities'])->name('hpc.activities');
        Route::get('/activities/create', [HpcController::class, 'createActivity'])->name('hpc.activities.create');
        Route::post('/activities', [HpcController::class, 'storeActivity'])->name('hpc.activities.store');
        Route::get('/activities/{id}/mark', [HpcController::class, 'markActivity'])->name('hpc.activities.mark');
        Route::post('/activities/{id}/mark', [HpcController::class, 'saveActivityMark'])->name('hpc.activities.save-mark');
        Route::match(['post', 'delete'], '/activities/{id}', [HpcController::class, 'destroyActivity'])->name('hpc.activities.destroy');

        // Progress Cards
        Route::get('/cards', [HpcController::class, 'cards'])->name('hpc.cards');
        Route::get('/cards/create', [HpcController::class, 'createCards'])->name('hpc.cards.create');
        Route::post('/cards', [HpcController::class, 'storeCards'])->name('hpc.cards.store');
        Route::get('/cards/{id}', [HpcController::class, 'showCard'])->name('hpc.cards.show');
        Route::post('/cards/{id}/ai-draft-summary', [HpcController::class, 'aiDraftSummary'])->name('hpc.cards.ai-draft-summary');
        Route::post('/cards/{id}/sections/{section}', [HpcController::class, 'updateCardSection'])->name('hpc.cards.update-section');
        Route::post('/cards/{id}/review', [HpcController::class, 'reviewCard'])->name('hpc.cards.review');
        Route::post('/cards/{id}/return', [HpcController::class, 'returnCard'])->name('hpc.cards.return');
        Route::post('/cards/{id}/publish', [HpcController::class, 'publishCard'])->name('hpc.cards.publish');
        Route::get('/cards/{id}/preview', [HpcController::class, 'previewCard'])->name('hpc.cards.preview');
        Route::get('/cards/{id}/colour', [HpcController::class, 'colourCard'])->name('hpc.cards.colour');

        // Frameworks / Editions
        Route::get('/frameworks', [HpcController::class, 'frameworks'])->name('hpc.frameworks');
        Route::get('/frameworks/{id}', [HpcController::class, 'showFramework'])->name('hpc.frameworks.show');
        Route::post('/frameworks/{id}/classes', [HpcController::class, 'saveFrameworkClasses'])->name('hpc.frameworks.classes');
        Route::match(['post', 'patch'], '/frameworks/{id}/toggle', [HpcController::class, 'toggleFramework'])->name('hpc.frameworks.toggle');

        // Card Appearance
        Route::get('/card-appearance', [HpcController::class, 'cardAppearance'])->name('hpc.card-appearance');
        Route::post('/card-appearance/edition-label', [HpcController::class, 'updateCardAppearance'])->name('hpc.card-appearance.edition-label');
        Route::post('/card-appearance/emblems', [HpcController::class, 'updateCardAppearance'])->name('hpc.card-appearance.emblem-store');
        Route::delete('/card-appearance/emblems', [HpcController::class, 'deleteCardEmblem'])->name('hpc.card-appearance.emblem-delete');
        Route::post('/card-appearance', [HpcController::class, 'updateCardAppearance'])->name('hpc.card-appearance.update');
    });

    // Classrooms Management Routes
    Route::prefix('classrooms')->name('classrooms.')->group(function () {
        // 1. Rooms
        Route::get('/rooms', [ClassroomController::class, 'rooms'])->name('rooms');
        Route::post('/rooms', [ClassroomController::class, 'storeRoom'])->name('rooms.store');
        Route::post('/rooms/quick-setup', [ClassroomController::class, 'quickSetup'])->name('rooms.quick-setup');
        Route::post('/quick-setup', [ClassroomController::class, 'quickSetup']);
        Route::post('/rooms/import-halls', [ClassroomController::class, 'importHalls'])->name('rooms.import-halls');
        Route::match(['post', 'put', 'patch'], '/rooms/{id}', [ClassroomController::class, 'updateRoom'])->name('rooms.update');
        Route::delete('/rooms/{id}', [ClassroomController::class, 'destroyRoom'])->name('rooms.destroy');

        // 2. Buildings & Blocks
        Route::get('/buildings', [ClassroomController::class, 'buildings'])->name('buildings');
        Route::post('/buildings', [ClassroomController::class, 'storeBuilding'])->name('buildings.store');
        Route::match(['post', 'put', 'patch'], '/buildings/{id}', [ClassroomController::class, 'updateBuilding'])->name('buildings.update');
        Route::delete('/buildings/{id}', [ClassroomController::class, 'destroyBuilding'])->name('buildings.destroy');

        // 3. Room Label Matching
        Route::get('/labels', [ClassroomController::class, 'labels'])->name('labels');
        Route::post('/labels/map', [ClassroomController::class, 'mapLabel'])->name('labels.map');
        Route::post('/labels/match', [ClassroomController::class, 'mapLabel']);

        // 4. Room Plan
        Route::get('/plan', [ClassroomController::class, 'plan'])->name('plan');
        Route::post('/plan', [ClassroomController::class, 'savePlan'])->name('plan.save');
        Route::post('/plan/save', [ClassroomController::class, 'savePlan']);
        Route::post('/plan/temporary', [ClassroomController::class, 'saveTemporaryAllocation'])->name('plan.temporary');
        Route::post('/plan/temporary-move', [ClassroomController::class, 'saveTemporaryAllocation']);

        // 5. Capacity Report
        Route::get('/plan/capacity', [ClassroomController::class, 'capacity'])->name('plan.capacity');

        // 6. Room Timetable
        Route::get('/timetable', [ClassroomController::class, 'timetable'])->name('timetable');

        // 7. Free Rooms
        Route::get('/free-rooms', [ClassroomController::class, 'freeRooms'])->name('free-rooms');

        // 8. Room Usage
        Route::get('/usage', [ClassroomController::class, 'usage'])->name('usage');

        // 9. Room Clashes
        Route::get('/clashes', [ClassroomController::class, 'clashes'])->name('clashes');

        // 10. Room Bookings
        Route::get('/bookings', [ClassroomController::class, 'bookings'])->name('bookings');
        Route::post('/bookings', [ClassroomController::class, 'storeBooking'])->name('bookings.store');
        Route::post('/bookings/settings', [ClassroomController::class, 'updateBookingSettings'])->name('bookings.settings');
        Route::post('/bookings/{id}/status', [ClassroomController::class, 'updateBookingStatus'])->name('bookings.status');
        Route::post('/bookings/{id}/approve', function(Illuminate\Http\Request $request, $id) {
            $request->merge(['status' => 'Approved']);
            return app(App\Http\Controllers\ClassroomController::class)->updateBookingStatus($request, $id);
        })->name('bookings.approve');
        Route::post('/bookings/{id}/reject', function(Illuminate\Http\Request $request, $id) {
            $request->merge(['status' => 'Rejected']);
            return app(App\Http\Controllers\ClassroomController::class)->updateBookingStatus($request, $id);
        })->name('bookings.reject');

        // 11. Room Maintenance
        Route::get('/maintenance', [ClassroomController::class, 'maintenance'])->name('maintenance');
        Route::post('/maintenance', [ClassroomController::class, 'storeMaintenance'])->name('maintenance.store');
        Route::match(['post', 'put'], '/maintenance/{id}', [ClassroomController::class, 'updateMaintenance'])->name('maintenance.update');

        // 12. Guide
        Route::get('/guide', [ClassroomController::class, 'guide'])->name('guide');
    });

    // =========================================================================
    // 🔥 COMPLETE MODULES & FACILITIES SUITE (19 MODULES LIVE DEMO MATCH)
    // =========================================================================
    Route::prefix('modules')->name('modules.')->group(function () {
        Route::get('/live-classes', [ModulesController::class, 'liveClasses'])->name('live-classes');
        Route::post('/live-classes/store', [ModulesController::class, 'storeLiveClass'])->name('live-classes.store');
        Route::get('/apps', [ModulesController::class, 'appsCenter'])->name('apps');
        Route::get('/study-center', [ModulesController::class, 'studyCenter'])->name('study-center');
        Route::get('/certificates', [ModulesController::class, 'certificates'])->name('certificates');
        Route::get('/id-cards', [ModulesController::class, 'idCards'])->name('id-cards');
        Route::get('/communicate', [ModulesController::class, 'communicate'])->name('communicate');
        Route::get('/library', [ModulesController::class, 'library'])->name('library');
        Route::get('/inventory', [ModulesController::class, 'inventory'])->name('inventory');
        Route::get('/transport', [ModulesController::class, 'transport'])->name('transport');
        Route::get('/hostel', [HostelController::class, 'dashboard'])->name('hostel');
        Route::get('/help-center', [HelpCenterController::class, 'articles'])->name('help-center');
        Route::get('/assets', [ModulesController::class, 'assets'])->name('assets');
        Route::get('/engagement', [ModulesController::class, 'engagement'])->name('engagement');
        Route::get('/cctv', [ModulesController::class, 'cctv'])->name('cctv');
        Route::get('/alumni', [ModulesController::class, 'alumni'])->name('alumni');
        Route::get('/labs', [LabController::class, 'index'])->name('labs');
        Route::get('/canteen', function() { return redirect()->route('canteen.dashboard'); })->name('canteen');
        Route::get('/courses', function() { return redirect()->route('courses.dashboard'); })->name('courses');
        Route::get('/reports', [ModulesController::class, 'reports'])->name('reports');
    });

    // Direct Live Demo Aliases - Study Center
    Route::prefix('study-center')->name('study-center.')->group(function () {
        Route::get('/', [ModulesController::class, 'studyCenter'])->name('index');
        Route::get('/dashboard', [ModulesController::class, 'studyCenter'])->name('dashboard');
        
        // Classwork
        Route::get('/classwork', function(\Illuminate\Http\Request $request) {
            return app(ModulesController::class)->studyCenter($request, 'classwork');
        })->name('classwork');
        Route::get('/classwork/create', [ModulesController::class, 'createClasswork'])->name('classwork.create');
        Route::post('/classwork', [ModulesController::class, 'storeClasswork'])->name('classwork.store');
        Route::delete('/classwork/{id}', [ModulesController::class, 'deleteClasswork'])->name('classwork.delete');

        // Syllabus
        Route::get('/syllabus', function(\Illuminate\Http\Request $request) {
            return app(ModulesController::class)->studyCenter($request, 'syllabus');
        })->name('syllabus');
        Route::post('/syllabus', [ModulesController::class, 'storeSyllabus'])->name('syllabus.store');
        Route::post('/syllabus/{id}/toggle', [ModulesController::class, 'toggleSyllabusStatus'])->name('syllabus.toggle');
        Route::delete('/syllabus/{id}', [ModulesController::class, 'deleteSyllabus'])->name('syllabus.delete');

        // Materials
        Route::get('/materials', function(\Illuminate\Http\Request $request) {
            return app(ModulesController::class)->studyCenter($request, 'materials');
        })->name('materials');
        Route::post('/materials', [ModulesController::class, 'storeMaterial'])->name('materials.store');
        Route::delete('/materials/{id}', [ModulesController::class, 'deleteMaterial'])->name('materials.delete');

        // Homework
        Route::get('/homework', function(\Illuminate\Http\Request $request) {
            return app(ModulesController::class)->studyCenter($request, 'homework');
        })->name('homework');
        Route::get('/homework/create', [ModulesController::class, 'createHomework'])->name('homework.create');
        Route::post('/homework', [ModulesController::class, 'storeHomework'])->name('homework.store');
        Route::delete('/homework/{id}', [ModulesController::class, 'deleteHomework'])->name('homework.delete');
        Route::get('/homework/{id}/submissions', [ModulesController::class, 'homeworkSubmissions'])->name('homework.submissions');
        Route::post('/homework/submissions/{id}/evaluate', [ModulesController::class, 'evaluateHomeworkSubmission'])->name('homework.submissions.evaluate');

        // Guide
        Route::get('/guide', [ModulesController::class, 'studyGuide'])->name('guide');

        // Live Classes link
        Route::get('/live-classes', [ModulesController::class, 'liveClasses'])->name('live-classes');
        Route::get('/live-classes/settings', function() {
            return redirect()->route('modules.live-classes', ['tab' => 'settings']);
        });
    });

    Route::get('/apps', [ModulesController::class, 'appsCenter']);

    Route::get('/certificate-templates', [ModulesController::class, 'certificates'])->name('certificates.templates');
    Route::get('/generate-document', function() { return redirect()->route('modules.certificates', ['tab' => 'generate']); });

    Route::prefix('certificates')->name('certificates.')->group(function () {
        Route::post('/templates', [ModulesController::class, 'storeCertificateTemplate'])->name('templates.store');
        Route::put('/templates/{id}', [ModulesController::class, 'updateCertificateTemplate'])->whereNumber('id')->name('templates.update');
        Route::post('/templates/{id}/default', [ModulesController::class, 'setDefaultCertificateTemplate'])->whereNumber('id')->name('templates.default');
        Route::post('/templates/{id}/clone', [ModulesController::class, 'cloneCertificateTemplate'])->whereNumber('id')->name('templates.clone');
        Route::get('/templates/{id}/preview', [ModulesController::class, 'previewCertificateTemplate'])->whereNumber('id')->name('templates.preview');
        Route::delete('/templates/{id}', [ModulesController::class, 'deleteCertificateTemplate'])->whereNumber('id')->name('templates.delete');

        Route::post('/generate', [ModulesController::class, 'generateCertificates'])->name('generate');
        Route::get('/issued/{id}/print', [ModulesController::class, 'printIssuedCertificate'])->whereNumber('id')->name('print');
        Route::post('/issued/{id}/revoke', [ModulesController::class, 'revokeIssuedCertificate'])->whereNumber('id')->name('revoke');
        Route::get('/issued/export', [ModulesController::class, 'exportIssuedCertificates'])->name('export');
        Route::post('/requests/{id}/handle', [ModulesController::class, 'handleCertificateRequest'])->whereNumber('id')->name('requests.handle');
    });

    // Direct Live Demo Aliases - ID Cards
    Route::prefix('id-cards')->name('id-cards.')->group(function () {
        // These three were closures calling the controller by hand. EnsureActionAllowed
        // resolves the ability from the route's "Controller@action", and a closure route
        // has none, so no permission rule could ever match them: the ID card screens were
        // open to every signed-in role however config/permissions.php was written.
        Route::get('/', [ModulesController::class, 'idCardsStudents'])->name('index');
        Route::get('/students', [ModulesController::class, 'idCardsStudents'])->name('students');
        Route::post('/students/generate', [ModulesController::class, 'generateStudentIdCards'])->name('students.generate');

        Route::get('/staff', [ModulesController::class, 'idCardsStaff'])->name('staff');
        Route::post('/staff/generate', [ModulesController::class, 'generateStaffIdCards'])->name('staff.generate');

        Route::get('/designs', [ModulesController::class, 'idCardsDesigns'])->name('designs');
        Route::post('/templates/store', [ModulesController::class, 'storeIdCardTemplate'])->name('templates.store');
        Route::post('/templates/{id}/default', [ModulesController::class, 'setDefaultTemplate'])->name('templates.default');
        Route::delete('/templates/{id}', [ModulesController::class, 'deleteIdCardTemplate'])->name('templates.delete');
    });

    Route::get('/staff-id-card', [ModulesController::class, 'idCardsStaff'])->name('staff.id-card');

    // =========================================================================
    // COMMUNICATE MODULE (Multi-School ERP Sub-menus)
    // =========================================================================
    // 1. Notice Board
    Route::get('/notices', [CommunicateController::class, 'noticesIndex'])->name('school.notices');
    Route::get('/notices/create', [CommunicateController::class, 'noticesCreate'])->name('school.notices.create');
    Route::post('/notices', [CommunicateController::class, 'noticesStore'])->name('school.notices.store');
    Route::get('/notices/{id}/edit', [CommunicateController::class, 'noticesEdit'])->name('school.notices.edit');
    Route::put('/notices/{id}', [CommunicateController::class, 'noticesUpdate'])->name('school.notices.update');
    Route::delete('/notices/{id}', [CommunicateController::class, 'noticesDestroy'])->name('school.notices.destroy');

    // 2. Events & Holidays
    Route::get('/events', [CommunicateController::class, 'eventsIndex'])->name('school.events');
    Route::get('/events/create', [CommunicateController::class, 'eventsCreate'])->name('school.events.create');
    Route::post('/events', [CommunicateController::class, 'eventsStore'])->name('school.events.store');
    Route::get('/events/{id}/edit', [CommunicateController::class, 'eventsEdit'])->name('school.events.edit');
    Route::put('/events/{id}', [CommunicateController::class, 'eventsUpdate'])->name('school.events.update');
    Route::delete('/events/{id}', [CommunicateController::class, 'eventsDestroy'])->name('school.events.destroy');

    // 3. Compose Broadcast & Broadcast History
    Route::get('/communicate/broadcast/create', [CommunicateController::class, 'broadcastCreate'])->name('school.communicate.broadcast.create');
    Route::post('/communicate/broadcast/ai-draft', [CommunicateController::class, 'aiDraftBroadcast'])->name('school.communicate.broadcast.ai-draft');
    Route::post('/communicate/broadcast/send', [CommunicateController::class, 'broadcastSend'])->name('school.communicate.broadcast.send');
    Route::get('/communicate/broadcast', [CommunicateController::class, 'broadcastHistory'])->name('school.communicate.broadcast');

    // 4. Broadcast Templates (Placed before {id} to avoid wildcard conflict)
    Route::get('/communicate/broadcast/templates', [CommunicateController::class, 'templatesIndex'])->name('school.communicate.templates');
    Route::post('/communicate/broadcast/templates', [CommunicateController::class, 'templatesStore'])->name('school.communicate.templates.store');
    Route::put('/communicate/broadcast/templates/{id}', [CommunicateController::class, 'templatesUpdate'])->name('school.communicate.templates.update')->whereNumber('id');
    Route::delete('/communicate/broadcast/templates/{id}', [CommunicateController::class, 'templatesDestroy'])->name('school.communicate.templates.destroy')->whereNumber('id');

    Route::get('/communicate/broadcast/{id}', [CommunicateController::class, 'broadcastShow'])->name('school.communicate.broadcast.show')->whereNumber('id');
    Route::post('/communicate/broadcast/{id}/resend', [CommunicateController::class, 'broadcastResend'])->name('school.communicate.broadcast.resend')->whereNumber('id');

    // 5. Image Gallery
    Route::get('/gallery', [CommunicateController::class, 'galleryIndex'])->name('school.gallery');
    Route::get('/gallery/create', [CommunicateController::class, 'galleryCreate'])->name('school.gallery.create');
    Route::post('/gallery', [CommunicateController::class, 'galleryStore'])->name('school.gallery.store');
    Route::get('/gallery/{id}', [CommunicateController::class, 'galleryShow'])->name('school.gallery.show');
    Route::get('/gallery/{id}/edit', [CommunicateController::class, 'galleryEdit'])->name('school.gallery.edit');
    Route::put('/gallery/{id}', [CommunicateController::class, 'galleryUpdate'])->name('school.gallery.update');
    Route::delete('/gallery/{id}', [CommunicateController::class, 'galleryDestroy'])->name('school.gallery.destroy');
    Route::post('/gallery/{id}/photos', [CommunicateController::class, 'galleryUploadPhotos'])->name('school.gallery.photos.upload');
    Route::delete('/gallery/{id}/photos/{photoId}', [CommunicateController::class, 'galleryDeletePhoto'])->name('school.gallery.photos.destroy');

    // 6. Comms Wallet
    Route::get('/comms', [CommunicateController::class, 'commsWallet'])->name('school.comms');
    Route::post('/comms/topup', [CommunicateController::class, 'commsTopup'])->name('school.comms.topup');
    Route::post('/comms/channel-source', [CommunicateController::class, 'commsChannelSource'])->name('school.comms.channel');
    Route::post('/comms/settings', [CommunicateController::class, 'commsSettings'])->name('school.comms.settings');

    Route::get('/library/dashboard', [ModulesController::class, 'library']);
    Route::get('/library/issue-return', function() { return redirect()->route('modules.library', ['tab' => 'issue-return']); });
    Route::get('/library/books', function() { return redirect()->route('modules.library', ['tab' => 'books']); });
    Route::get('/library/categories', function() { return redirect()->route('modules.library', ['tab' => 'categories']); });

    // =========================================================================
    // 🔥 COMPLETE INVENTORY & STOCK SUITE (All 11 Sub-Menus & Sub-Pages)
    // =========================================================================
    Route::get('/inventory/dashboard', [InventoryController::class, 'dashboard'])->name('school.inventory.dashboard');
    Route::get('/inventory', [InventoryController::class, 'dashboard']); // alias

    // Items
    Route::get('/inventory/items', [InventoryController::class, 'itemsIndex'])->name('school.inventory.items');
    Route::get('/inventory/items/create', [InventoryController::class, 'itemsCreate'])->name('school.inventory.items.create');
    Route::post('/inventory/items', [InventoryController::class, 'itemsStore'])->name('school.inventory.items.store');
    Route::get('/inventory/items/{id}/edit', [InventoryController::class, 'itemsEdit'])->name('school.inventory.items.edit')->whereNumber('id');
    Route::put('/inventory/items/{id}', [InventoryController::class, 'itemsUpdate'])->name('school.inventory.items.update')->whereNumber('id');
    Route::delete('/inventory/items/{id}', [InventoryController::class, 'itemsDestroy'])->name('school.inventory.items.destroy')->whereNumber('id');

    // Categories
    Route::get('/inventory/categories', [InventoryController::class, 'categoriesIndex'])->name('school.inventory.categories');
    Route::post('/inventory/categories', [InventoryController::class, 'categoriesStore'])->name('school.inventory.categories.store');
    Route::put('/inventory/categories/{id}', [InventoryController::class, 'categoriesUpdate'])->name('school.inventory.categories.update')->whereNumber('id');
    Route::delete('/inventory/categories/{id}', [InventoryController::class, 'categoriesDestroy'])->name('school.inventory.categories.destroy')->whereNumber('id');

    // Suppliers
    Route::get('/inventory/suppliers', [InventoryController::class, 'suppliersIndex'])->name('school.inventory.suppliers');
    Route::post('/inventory/suppliers', [InventoryController::class, 'suppliersStore'])->name('school.inventory.suppliers.store');
    Route::put('/inventory/suppliers/{id}', [InventoryController::class, 'suppliersUpdate'])->name('school.inventory.suppliers.update')->whereNumber('id');
    Route::delete('/inventory/suppliers/{id}', [InventoryController::class, 'suppliersDestroy'])->name('school.inventory.suppliers.destroy')->whereNumber('id');

    // Stock Management & Adjustments
    Route::get('/inventory/add-stock', [InventoryController::class, 'addStockForm'])->name('school.inventory.add-stock');
    Route::post('/inventory/add-stock', [InventoryController::class, 'addStockStore'])->name('school.inventory.add-stock.store');
    Route::get('/inventory/adjustments', [InventoryController::class, 'adjustmentsIndex'])->name('school.inventory.adjustments');
    Route::post('/inventory/adjustments', [InventoryController::class, 'adjustmentsStore'])->name('school.inventory.adjustments.store');

    // Issue & Return Items
    Route::get('/inventory/issue-item', [InventoryController::class, 'issueItemIndex'])->name('school.inventory.issue-item');
    Route::post('/inventory/issue-item', [InventoryController::class, 'issueItemStore'])->name('school.inventory.issue-item.store');
    Route::match(['post', 'put'], '/inventory/return-item/{id}', [InventoryController::class, 'returnItem'])->name('school.inventory.return-item')->whereNumber('id');

    // Point of Sale & Sales
    Route::get('/inventory/sales/create', [InventoryController::class, 'posCreate'])->name('school.inventory.sales.create');
    Route::post('/inventory/sales', [InventoryController::class, 'posStore'])->name('school.inventory.sales.store');
    Route::get('/inventory/sales', [InventoryController::class, 'salesHistory'])->name('school.inventory.sales');
    Route::get('/inventory/sales/{id}', [InventoryController::class, 'salesShow'])->name('school.inventory.sales.show')->whereNumber('id');

    // Purchase Orders
    Route::get('/inventory/purchase-orders', [InventoryController::class, 'purchaseOrdersIndex'])->name('school.inventory.purchase-orders');
    Route::get('/inventory/purchase-orders/create', [InventoryController::class, 'purchaseOrdersCreate'])->name('school.inventory.purchase-orders.create');
    Route::post('/inventory/purchase-orders', [InventoryController::class, 'purchaseOrdersStore'])->name('school.inventory.purchase-orders.store');
    Route::get('/inventory/purchase-orders/{id}', [InventoryController::class, 'purchaseOrdersShow'])->name('school.inventory.purchase-orders.show')->whereNumber('id');
    Route::post('/inventory/purchase-orders/{id}/approve', [InventoryController::class, 'purchaseOrdersApprove'])->name('school.inventory.purchase-orders.approve')->whereNumber('id');
    Route::post('/inventory/purchase-orders/{id}/cancel', [InventoryController::class, 'purchaseOrdersCancel'])->name('school.inventory.purchase-orders.cancel')->whereNumber('id');

    // Goods Receipts (GRNs)
    Route::get('/inventory/grns', [InventoryController::class, 'grnsIndex'])->name('school.inventory.grns');
    Route::get('/inventory/grns/{id}', [InventoryController::class, 'grnShow'])->name('school.inventory.grns.show')->whereNumber('id');
    Route::post('/inventory/purchase-orders/{id}/receive-goods', [InventoryController::class, 'grnReceivePo'])->name('school.inventory.grns.receive')->whereNumber('id');

    // Supplier Payments
    Route::get('/inventory/supplier-payments', [InventoryController::class, 'supplierPaymentsIndex'])->name('school.inventory.supplier-payments');
    Route::post('/inventory/supplier-payments', [InventoryController::class, 'supplierPaymentsStore'])->name('school.inventory.supplier-payments.store');

    // Auxiliary Inventory Tabs
    Route::get('/inventory/vendor-collections', [InventoryController::class, 'vendorCollections'])->name('school.inventory.vendor-collections');
    Route::get('/inventory/reports', [InventoryController::class, 'reports'])->name('school.inventory.reports');
    Route::get('/inventory/guide', [InventoryController::class, 'guide'])->name('school.inventory.guide');

    // =========================================================================
    // 🔥 COMPLETE TRANSPORT MANAGEMENT SUITE
    // =========================================================================
    Route::get('/transport/dashboard', [TransportController::class, 'dashboard'])->name('school.transport.dashboard');
    Route::get('/transport', [TransportController::class, 'dashboard']); // alias

    // Vehicles
    Route::get('/transport/vehicles', [TransportController::class, 'vehiclesIndex'])->name('school.transport.vehicles');
    Route::get('/transport/vehicles/create', [TransportController::class, 'vehiclesCreate'])->name('school.transport.vehicles.create');
    Route::post('/transport/vehicles', [TransportController::class, 'vehiclesStore'])->name('school.transport.vehicles.store');
    Route::get('/transport/vehicles/{id}/edit', [TransportController::class, 'vehiclesEdit'])->name('school.transport.vehicles.edit')->whereNumber('id');
    Route::put('/transport/vehicles/{id}', [TransportController::class, 'vehiclesUpdate'])->name('school.transport.vehicles.update')->whereNumber('id');
    Route::delete('/transport/vehicles/{id}', [TransportController::class, 'vehiclesDestroy'])->name('school.transport.vehicles.destroy')->whereNumber('id');

    // Routes & Route Details
    Route::get('/transport/routes', [TransportController::class, 'routesIndex'])->name('school.transport.routes');
    Route::get('/transport/routes/create', [TransportController::class, 'routesCreate'])->name('school.transport.routes.create');
    Route::post('/transport/routes', [TransportController::class, 'routesStore'])->name('school.transport.routes.store');
    Route::get('/transport/routes/{id}', [TransportController::class, 'routesShow'])->name('school.transport.routes.show')->whereNumber('id');
    Route::get('/transport/routes/{id}/edit', [TransportController::class, 'routesEdit'])->name('school.transport.routes.edit')->whereNumber('id');
    Route::put('/transport/routes/{id}', [TransportController::class, 'routesUpdate'])->name('school.transport.routes.update')->whereNumber('id');
    Route::delete('/transport/routes/{id}', [TransportController::class, 'routesDestroy'])->name('school.transport.routes.destroy')->whereNumber('id');

    // Route Sub-resources: Schedules (Runs), Stops, Student Assignment
    Route::post('/transport/routes/{id}/schedules', [TransportController::class, 'scheduleStore'])->name('school.transport.routes.schedules.store')->whereNumber('id');
    Route::delete('/transport/schedules/{id}', [TransportController::class, 'scheduleDestroy'])->name('school.transport.routes.schedules.destroy')->whereNumber('id');
    Route::post('/transport/routes/{id}/stops', [TransportController::class, 'stopStore'])->name('school.transport.routes.stops.store')->whereNumber('id');
    Route::delete('/transport/stops/{id}', [TransportController::class, 'stopDestroy'])->name('school.transport.routes.stops.destroy')->whereNumber('id');
    Route::post('/transport/routes/{id}/assign', [TransportController::class, 'assignStudent'])->name('school.transport.routes.assign')->whereNumber('id');
    Route::delete('/transport/students/{id}/remove', [TransportController::class, 'removeStudent'])->name('school.transport.routes.remove-student')->whereNumber('id');

    // Live Operations & Tracking
    Route::get('/transport/live', [TransportController::class, 'liveOperations'])->name('school.transport.live');
    Route::get('/transport/tracking', [TransportController::class, 'liveTracking'])->name('school.transport.tracking');

    // Drivers
    Route::get('/transport/drivers', [TransportController::class, 'driversIndex'])->name('school.transport.drivers');
    Route::post('/transport/drivers', [TransportController::class, 'driversStore'])->name('school.transport.drivers.store');
    Route::put('/transport/drivers/{id}', [TransportController::class, 'driversUpdate'])->name('school.transport.drivers.update')->whereNumber('id');
    Route::delete('/transport/drivers/{id}', [TransportController::class, 'driversDestroy'])->name('school.transport.drivers.destroy')->whereNumber('id');

    // Fee Settings, Boarding Register, Guide
    Route::get('/transport/fee-settings', [TransportController::class, 'feeSettings'])->name('school.transport.fee-settings');
    Route::post('/transport/fee-settings', [TransportController::class, 'feeSettingsStore'])->name('school.transport.fee-settings.store');
    Route::get('/transport/reports/boarding', [TransportController::class, 'boardingReport'])->name('school.transport.reports.boarding');
    Route::get('/transport/guide', [TransportController::class, 'guide'])->name('school.transport.guide');

    // =========================================================================
    // 🔥 COMPLETE HOSTEL MANAGEMENT SUITE
    // =========================================================================
    Route::get('/hostel/dashboard', [HostelController::class, 'dashboard'])->name('school.hostel.dashboard');
    Route::get('/hostel', [HostelController::class, 'dashboard'])->name('modules.hostel'); // alias & legacy
    Route::get('/hostel/guide', [HostelController::class, 'guide'])->name('school.hostel.guide');

    // Student Allocation
    Route::get('/hostel/allocations', [HostelController::class, 'allocations'])->name('school.hostel.allocations');
    Route::post('/hostel/allocations', [HostelController::class, 'allocateStudent'])->name('school.hostel.allocations.store');
    Route::delete('/hostel/allocations/{id}', [HostelController::class, 'unallocateStudent'])->name('school.hostel.allocations.destroy')->whereNumber('id');

    // Rooms
    Route::get('/hostel/rooms', [HostelController::class, 'rooms'])->name('school.hostel.rooms');
    Route::post('/hostel/rooms', [HostelController::class, 'storeRoom'])->name('school.hostel.rooms.store');
    Route::put('/hostel/rooms/{id}', [HostelController::class, 'updateRoom'])->name('school.hostel.rooms.update')->whereNumber('id');
    Route::delete('/hostel/rooms/{id}', [HostelController::class, 'destroyRoom'])->name('school.hostel.rooms.destroy')->whereNumber('id');

    // Room Types
    Route::get('/hostel/room-types', [HostelController::class, 'roomTypes'])->name('school.hostel.room-types');
    Route::post('/hostel/room-types', [HostelController::class, 'storeRoomType'])->name('school.hostel.room-types.store');
    Route::put('/hostel/room-types/{id}', [HostelController::class, 'updateRoomType'])->name('school.hostel.room-types.update')->whereNumber('id');
    Route::delete('/hostel/room-types/{id}', [HostelController::class, 'destroyRoomType'])->name('school.hostel.room-types.destroy')->whereNumber('id');

    // Hostels
    Route::get('/hostel/hostels', [HostelController::class, 'hostels'])->name('school.hostel.hostels');
    Route::get('/hostel/hostels/create', [HostelController::class, 'createHostel'])->name('school.hostel.hostels.create');
    Route::post('/hostel/hostels', [HostelController::class, 'storeHostel'])->name('school.hostel.hostels.store');
    Route::get('/hostel/hostels/{id}/edit', [HostelController::class, 'editHostel'])->name('school.hostel.hostels.edit')->whereNumber('id');
    Route::put('/hostel/hostels/{id}', [HostelController::class, 'updateHostel'])->name('school.hostel.hostels.update')->whereNumber('id');
    Route::delete('/hostel/hostels/{id}', [HostelController::class, 'destroyHostel'])->name('school.hostel.hostels.destroy')->whereNumber('id');

    // =========================================================================
    // 🔥 COMPLETE HELP CENTER & KNOWLEDGE BASE SUITE
    // =========================================================================
    // Articles & Knowledge Base
    Route::get('/knowledge-base/articles', [HelpCenterController::class, 'articles'])->name('school.help-center.articles');
    Route::get('/knowledge-base/articles/create', [HelpCenterController::class, 'createArticle'])->name('school.help-center.articles.create');
    Route::post('/knowledge-base/articles', [HelpCenterController::class, 'storeArticle'])->name('school.help-center.articles.store');
    Route::get('/knowledge-base/articles/{id}', [HelpCenterController::class, 'showArticle'])->name('school.help-center.articles.show')->whereNumber('id');
    Route::get('/knowledge-base/articles/{id}/edit', [HelpCenterController::class, 'editArticle'])->name('school.help-center.articles.edit')->whereNumber('id');
    Route::put('/knowledge-base/articles/{id}', [HelpCenterController::class, 'updateArticle'])->name('school.help-center.articles.update')->whereNumber('id');
    Route::delete('/knowledge-base/articles/{id}', [HelpCenterController::class, 'destroyArticle'])->name('school.help-center.articles.destroy')->whereNumber('id');

    // Categories
    Route::get('/knowledge-base/categories', [HelpCenterController::class, 'categories'])->name('school.help-center.categories');
    Route::get('/knowledge-base/categories/create', [HelpCenterController::class, 'createCategory'])->name('school.help-center.categories.create');
    Route::post('/knowledge-base/categories', [HelpCenterController::class, 'storeCategory'])->name('school.help-center.categories.store');
    Route::get('/knowledge-base/categories/{id}/edit', [HelpCenterController::class, 'editCategory'])->name('school.help-center.categories.edit')->whereNumber('id');
    Route::put('/knowledge-base/categories/{id}', [HelpCenterController::class, 'updateCategory'])->name('school.help-center.categories.update')->whereNumber('id');
    Route::delete('/knowledge-base/categories/{id}', [HelpCenterController::class, 'destroyCategory'])->name('school.help-center.categories.destroy')->whereNumber('id');

    // AI Chatbot
    Route::get('/knowledge-base/chatbot', [HelpCenterController::class, 'chatbot'])->name('school.help-center.chatbot');
    Route::get('/knowledge-base/chatbot/my-usage', [HelpCenterController::class, 'chatbotUsage'])->name('school.help-center.chatbot.usage');
    Route::get('/knowledge-base/chatbot/conversations', [HelpCenterController::class, 'chatbotConversations'])->name('school.help-center.chatbot.conversations');
    Route::get('/knowledge-base/chatbot/conversations/{id}', [HelpCenterController::class, 'chatbotConversation'])->name('school.help-center.chatbot.conversation');
    Route::get('/knowledge-base/chatbot/student-import-template', [HelpCenterController::class, 'downloadStudentImportTemplate'])->name('school.help-center.chatbot.student-template');
    Route::get('/knowledge-base/chatbot/staff-import-template', [HelpCenterController::class, 'downloadStaffImportTemplate'])->name('school.help-center.chatbot.staff-template');
    Route::get('/knowledge-base/chatbot/income-report', [HelpCenterController::class, 'downloadIncomeReport'])->name('school.help-center.chatbot.income-report');
    Route::get('/knowledge-base/chatbot/report/{type}', [HelpCenterController::class, 'downloadErpReport'])->name('school.help-center.chatbot.report');
    Route::post('/knowledge-base/chatbot/message', [HelpCenterController::class, 'chatbotMessage'])->name('school.help-center.chatbot.message');

    // Aliases
    Route::get('/help-center', [HelpCenterController::class, 'articles'])->name('modules.help-center');
    Route::get('/knowledge-base', [HelpCenterController::class, 'articles']);

    // =========================================================================
    // ASSET MANAGEMENT FULL SUITE
    // =========================================================================
    Route::prefix('assets')->group(function () {
        // 1. Dashboard
        Route::get('/dashboard', [AssetManagementController::class, 'dashboard'])->name('school.assets.dashboard');

        // 2. Asset Register
        Route::get('/assets', [AssetManagementController::class, 'assetsIndex'])->name('school.assets.assets');
        Route::get('/assets/create', [AssetManagementController::class, 'assetCreate'])->name('school.assets.assets.create');
        Route::post('/assets', [AssetManagementController::class, 'assetStore'])->name('school.assets.assets.store');
        Route::get('/assets/tags/print', [AssetManagementController::class, 'assetTagsPrintSheet'])->name('school.assets.assets.tags.print');
        Route::get('/assets/{id}', [AssetManagementController::class, 'assetShow'])->name('school.assets.assets.show')->whereNumber('id');
        Route::get('/assets/{id}/edit', [AssetManagementController::class, 'assetEdit'])->name('school.assets.assets.edit')->whereNumber('id');
        Route::put('/assets/{id}', [AssetManagementController::class, 'assetUpdate'])->name('school.assets.assets.update')->whereNumber('id');
        Route::delete('/assets/{id}', [AssetManagementController::class, 'assetDestroy'])->name('school.assets.assets.destroy')->whereNumber('id');
        Route::get('/assets/{id}/tag', [AssetManagementController::class, 'assetTagSingle'])->name('school.assets.assets.tag')->whereNumber('id');

        // 3. Categories
        Route::get('/categories', [AssetManagementController::class, 'categoriesIndex'])->name('school.assets.categories');
        Route::post('/categories', [AssetManagementController::class, 'categoryStore'])->name('school.assets.categories.store');
        Route::put('/categories/{id}', [AssetManagementController::class, 'categoryUpdate'])->name('school.assets.categories.update')->whereNumber('id');
        Route::delete('/categories/{id}', [AssetManagementController::class, 'categoryDestroy'])->name('school.assets.categories.destroy')->whereNumber('id');

        // 4. Assignments / Allocations
        Route::get('/assignments', [AssetManagementController::class, 'assignmentsIndex'])->name('school.assets.assignments');
        Route::post('/assignments', [AssetManagementController::class, 'assignmentStore'])->name('school.assets.assignments.store');
        Route::post('/assignments/{id}/return', [AssetManagementController::class, 'assignmentReturn'])->name('school.assets.assignments.return')->whereNumber('id');
        Route::post('/assignments/{id}/transfer', [AssetManagementController::class, 'assignmentTransfer'])->name('school.assets.assignments.transfer')->whereNumber('id');

        // 5. Depreciation
        Route::get('/depreciation', [AssetManagementController::class, 'depreciationIndex'])->name('school.assets.depreciation');
        Route::post('/depreciation/run', [AssetManagementController::class, 'depreciationRun'])->name('school.assets.depreciation.run');

        // 6. Maintenance
        Route::get('/maintenance', [AssetManagementController::class, 'maintenanceIndex'])->name('school.assets.maintenance');
        Route::post('/maintenance/schedules', [AssetManagementController::class, 'scheduleStore'])->name('school.assets.maintenance.schedules.store');
        Route::put('/maintenance/schedules/{id}', [AssetManagementController::class, 'scheduleUpdate'])->name('school.assets.maintenance.schedules.update')->whereNumber('id');
        Route::delete('/maintenance/schedules/{id}', [AssetManagementController::class, 'scheduleDestroy'])->name('school.assets.maintenance.schedules.destroy')->whereNumber('id');
        Route::post('/maintenance/logs', [AssetManagementController::class, 'logStore'])->name('school.assets.maintenance.logs.store');
        Route::post('/maintenance/logs/{id}/complete', [AssetManagementController::class, 'logComplete'])->name('school.assets.maintenance.logs.complete')->whereNumber('id');

        // 7. Disposals
        Route::get('/disposals', [AssetManagementController::class, 'disposalsIndex'])->name('school.assets.disposals');
        Route::post('/disposals', [AssetManagementController::class, 'disposalStore'])->name('school.assets.disposals.store');

        // 8. Audits
        Route::get('/audits', [AssetManagementController::class, 'auditsIndex'])->name('school.assets.audits');
        Route::get('/audits/create', [AssetManagementController::class, 'auditCreate'])->name('school.assets.audits.create');
        Route::post('/audits', [AssetManagementController::class, 'auditStore'])->name('school.assets.audits.store');
        Route::get('/audits/{id}', [AssetManagementController::class, 'auditShow'])->name('school.assets.audits.show')->whereNumber('id');
        Route::post('/audits/{id}/items/{itemId}/verify', [AssetManagementController::class, 'auditItemVerify'])->name('school.assets.audits.verify')->whereNumber('id')->whereNumber('itemId');
        Route::post('/audits/{id}/complete', [AssetManagementController::class, 'auditComplete'])->name('school.assets.audits.complete')->whereNumber('id');

        // 9. Reports
        Route::get('/reports', [AssetManagementController::class, 'reportsIndex'])->name('school.assets.reports');
        Route::get('/reports/{type}', [AssetManagementController::class, 'reportShow'])->name('school.assets.reports.show');
        Route::get('/reports/{type}/export', [AssetManagementController::class, 'reportExport'])->name('school.assets.reports.export');
    });

    // =========================================================================
    // ENGAGEMENT FULL SUITE (CREATIVES, BIRTHDAYS, FESTIVALS, SETTINGS)
    // =========================================================================
    Route::prefix('engagement')->group(function () {
        // 1. Creatives / Designs
        Route::get('/designs', [EngagementController::class, 'designsIndex'])->name('school.engagement.designs');
        Route::get('/designs/create', [EngagementController::class, 'designCreate'])->name('school.engagement.designs.create');
        Route::post('/designs', [EngagementController::class, 'designStore'])->name('school.engagement.designs.store');
        Route::get('/designs/{id}/preview', [EngagementController::class, 'designPreview'])->name('school.engagement.designs.preview')->whereNumber('id');
        Route::get('/designs/{id}/edit', [EngagementController::class, 'designEdit'])->name('school.engagement.designs.edit')->whereNumber('id');
        Route::put('/designs/{id}', [EngagementController::class, 'designUpdate'])->name('school.engagement.designs.update')->whereNumber('id');
        Route::delete('/designs/{id}', [EngagementController::class, 'designDestroy'])->name('school.engagement.designs.destroy')->whereNumber('id');
        Route::post('/designs/{id}/clone', [EngagementController::class, 'designClone'])->name('school.engagement.designs.clone')->whereNumber('id');

        // 2. Birthday Manager
        Route::get('/birthdays', [EngagementController::class, 'birthdaysIndex'])->name('school.engagement.birthdays');
        Route::post('/birthdays/send', [EngagementController::class, 'sendBirthdayGreeting'])->name('school.engagement.birthdays.send');

        // 3. Festival Greetings
        Route::get('/festivals', [EngagementController::class, 'festivalsIndex'])->name('school.engagement.festivals');
        Route::post('/festivals', [EngagementController::class, 'festivalStore'])->name('school.engagement.festivals.store');
        Route::post('/festivals/send', [EngagementController::class, 'sendFestivalGreeting'])->name('school.engagement.festivals.send');
        Route::delete('/festivals/{id}', [EngagementController::class, 'festivalDestroy'])->name('school.engagement.festivals.destroy')->whereNumber('id');

        // 4. Auto-send Settings
        Route::get('/settings', [EngagementController::class, 'settingsIndex'])->name('school.engagement.settings');
        Route::put('/settings', [EngagementController::class, 'settingsUpdate'])->name('school.engagement.settings.update');
        Route::post('/settings/test', [EngagementController::class, 'sendTestGreeting'])->name('school.engagement.settings.test');
    });

    Route::get('/cctv/wall', [ModulesController::class, 'cctv']);
    Route::get('/cctv/cameras', function() { return redirect()->route('modules.cctv', ['tab' => 'cameras']); });
    Route::get('/cctv/logs', function() { return redirect()->route('modules.cctv', ['tab' => 'logs']); });

    // Alumni Management Suite
    Route::prefix('alumni')->group(function () {
        Route::get('/dashboard', [AlumniController::class, 'dashboard'])->name('alumni.dashboard');
        Route::put('/settings', [AlumniController::class, 'updateSettings'])->name('alumni.settings');
        Route::post('/sync', [AlumniController::class, 'sync'])->name('alumni.sync');
        Route::get('/export', [AlumniController::class, 'export'])->name('alumni.export');
        Route::get('/guide', [AlumniController::class, 'guide'])->name('alumni.guide');
        Route::get('/checkin', [AlumniController::class, 'checkin'])->name('alumni.checkin');

        // Events
        Route::prefix('events')->group(function () {
            Route::get('/', [AlumniController::class, 'events'])->name('alumni.events');
            Route::get('/create', [AlumniController::class, 'createEvent'])->name('alumni.events.create');
            Route::post('/', [AlumniController::class, 'storeEvent'])->name('alumni.events.store');
            Route::get('/{id}', [AlumniController::class, 'showEvent'])->name('alumni.events.show');
            Route::get('/{id}/edit', [AlumniController::class, 'editEvent'])->name('alumni.events.edit');
            Route::put('/{id}', [AlumniController::class, 'updateEvent'])->name('alumni.events.update');
            Route::delete('/{id}', [AlumniController::class, 'destroyEvent'])->name('alumni.events.destroy');
            Route::post('/{id}/publish', [AlumniController::class, 'publishEvent'])->name('alumni.events.publish');
            Route::post('/{id}/complete', [AlumniController::class, 'completeEvent'])->name('alumni.events.complete');
            Route::post('/{id}/cancel', [AlumniController::class, 'cancelEvent'])->name('alumni.events.cancel');
            Route::post('/{id}/rsvps', [AlumniController::class, 'storeRsvp'])->name('alumni.events.rsvps.store');
            Route::get('/{id}/export', [AlumniController::class, 'exportEvent'])->name('alumni.events.export');
            Route::get('/{id}/poster', [AlumniController::class, 'posterEvent'])->name('alumni.events.poster');

            // Desk Check-in Endpoints
            Route::get('/{id}/desk', [AlumniController::class, 'desk'])->name('alumni.events.desk');
            Route::get('/{id}/desk/search', [AlumniController::class, 'deskSearch'])->name('alumni.events.desk.search');
            Route::post('/{id}/desk/checkin', [AlumniController::class, 'deskCheckin'])->name('alumni.events.desk.checkin');
            Route::post('/{id}/desk/undo', [AlumniController::class, 'deskUndo'])->name('alumni.events.desk.undo');
            Route::post('/{id}/desk/walk-in', [AlumniController::class, 'deskWalkin'])->name('alumni.events.desk.walkin');
        });

        // Directory
        Route::get('/', [AlumniController::class, 'index'])->name('alumni.index');
        Route::get('/create', [AlumniController::class, 'create'])->name('alumni.create');
        Route::post('/', [AlumniController::class, 'store'])->name('alumni.store');
        Route::get('/{id}', [AlumniController::class, 'show'])->name('alumni.show');
        Route::get('/{id}/edit', [AlumniController::class, 'edit'])->name('alumni.edit');
        Route::put('/{id}', [AlumniController::class, 'update'])->name('alumni.update');
        Route::delete('/{id}', [AlumniController::class, 'destroy'])->name('alumni.destroy');
        Route::post('/{id}/verify', [AlumniController::class, 'verify'])->name('alumni.verify');
        Route::post('/{id}/archive', [AlumniController::class, 'archive'])->name('alumni.archive');
        Route::post('/{id}/restore', [AlumniController::class, 'restore'])->name('alumni.restore');
        Route::post('/leavers/{id}', [AlumniController::class, 'addLeaver'])->name('alumni.add_leaver');
    });

    // Lab Management Suite
    Route::prefix('labs')->name('labs.')->group(function () {
        Route::get('/', [LabController::class, 'index'])->name('index');
        Route::post('/', [LabController::class, 'store'])->name('store');
        
        // Batches
        Route::get('/batches', [LabController::class, 'batches'])->name('batches');
        Route::post('/batches/{id}', [LabController::class, 'batchesDestroy'])->name('batches.destroy');
        Route::delete('/batches/{id}', [LabController::class, 'batchesDestroy']);
        Route::post('/{id}/batches/split', [LabController::class, 'batchesSplit'])->name('batches.split');
        Route::post('/{id}/batches/save', [LabController::class, 'batchesSave'])->name('batches.save');
        Route::post('/{id}/batches/add', [LabController::class, 'batchesAdd'])->name('batches.add');

        // Practical Register (Sessions)
        Route::get('/sessions', [LabController::class, 'sessions'])->name('sessions');
        Route::get('/sessions/create', [LabController::class, 'sessionsCreate'])->name('sessions.create');
        Route::post('/sessions', [LabController::class, 'sessionsStore'])->name('sessions.store');
        Route::get('/sessions/{id}/edit', [LabController::class, 'sessionsEdit'])->name('sessions.edit');
        Route::put('/sessions/{id}', [LabController::class, 'sessionsUpdate'])->name('sessions.update');
        Route::delete('/sessions/{id}', [LabController::class, 'sessionsDestroy'])->name('sessions.destroy');

        // Issue Desk
        Route::get('/issues', [LabController::class, 'issues'])->name('issues');
        Route::get('/issues/create', [LabController::class, 'issuesCreate'])->name('issues.create');
        Route::post('/issues', [LabController::class, 'issuesStore'])->name('issues.store');
        Route::post('/issues/slip/{slipNo}/receive-all', [LabController::class, 'issuesReceiveAll'])->name('issues.receive_all');
        Route::post('/issues/{id}/receive', [LabController::class, 'issuesReceive'])->name('issues.receive');

        // Incidents
        Route::get('/incidents', [LabController::class, 'incidents'])->name('incidents');
        Route::get('/incidents/report', [LabController::class, 'incidentsReport'])->name('incidents.report');
        Route::post('/incidents', [LabController::class, 'incidentsStore'])->name('incidents.store');
        Route::get('/incidents/{id}', [LabController::class, 'incidentsShow'])->name('incidents.show');
        Route::post('/incidents/{id}/close', [LabController::class, 'incidentsClose'])->name('incidents.close');

        // Reports & Guide
        Route::get('/reports', [LabController::class, 'reports'])->name('reports');
        Route::get('/guide', [LabController::class, 'guide'])->name('guide');

        // Individual Lab
        Route::get('/{id}', [LabController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [LabController::class, 'edit'])->name('edit');
        Route::put('/{id}', [LabController::class, 'update'])->name('update');
        Route::post('/{id}/toggle-active', [LabController::class, 'toggleActive'])->name('toggle_active');
        Route::get('/{id}/rules', [LabController::class, 'rules'])->name('rules');

        // Equipment items
        Route::post('/{id}/items', [LabController::class, 'itemsStore'])->name('items.store');
        Route::put('/{id}/items/{itemId}', [LabController::class, 'itemsUpdate'])->name('items.update');
        Route::delete('/{id}/items/{itemId}', [LabController::class, 'itemsDestroy'])->name('items.destroy');
    });

    Route::prefix('canteen')->name('canteen.')->group(function () {
        Route::get('/', [CanteenController::class, 'dashboard'])->name('dashboard');
        Route::get('/pos', [CanteenController::class, 'pos'])->name('pos');
        Route::post('/pos/identify', [CanteenController::class, 'posIdentify'])->name('pos.identify');
        Route::get('/pos/search', [CanteenController::class, 'posSearch'])->name('pos.search');
        Route::match(['GET', 'POST'], '/pos/holder', [CanteenController::class, 'posHolder'])->name('pos.holder');
        Route::post('/pos/sale', [CanteenController::class, 'posSale'])->name('pos.sale');
        Route::get('/pos/recent', [CanteenController::class, 'posRecent'])->name('pos.recent');
        Route::post('/pos/products/{id}/sold-out', [CanteenController::class, 'posSoldOut'])->name('pos.soldOut');
        Route::post('/pos/orders/{id}/void', [CanteenController::class, 'posVoid'])->name('pos.void');
        Route::post('/pos/topup', [CanteenController::class, 'posTopup'])->name('pos.topup');
        Route::get('/pos/orders/{id}/receipt', [CanteenController::class, 'posReceipt'])->name('pos.receipt');

        // Wallets
        Route::get('/wallets', [CanteenController::class, 'wallets'])->name('wallets');
        Route::post('/wallets/open', [CanteenController::class, 'walletOpen'])->name('wallets.open');
        Route::get('/wallets/{id}', [CanteenController::class, 'walletShow'])->name('wallets.show');
        Route::post('/wallets/{id}/freeze', [CanteenController::class, 'walletFreeze'])->name('wallets.freeze');
        Route::post('/wallets/{id}/pin', [CanteenController::class, 'walletPin'])->name('wallets.pin');
        Route::post('/wallets/{id}/limits', [CanteenController::class, 'walletLimits'])->name('wallets.limits');
        Route::post('/wallets/{id}/cards', [CanteenController::class, 'walletCards'])->name('wallets.cards');
        Route::post('/wallets/{id}/adjust', [CanteenController::class, 'walletAdjust'])->name('wallets.adjust');
        Route::post('/wallets/{id}/topup', [CanteenController::class, 'walletTopup'])->name('wallets.topup');

        // Transactions & Top-ups
        Route::get('/transactions', [CanteenController::class, 'transactions'])->name('transactions');
        Route::get('/topups', [CanteenController::class, 'topups'])->name('topups');
        Route::post('/topups/{id}/confirm', [CanteenController::class, 'confirmTopup'])->whereNumber('id')->name('topups.confirm');
        Route::post('/topups/{id}/reject', [CanteenController::class, 'rejectTopup'])->whereNumber('id')->name('topups.reject');

        // Refunds
        Route::get('/refunds', [CanteenController::class, 'refunds'])->name('refunds');
        Route::post('/refunds', [CanteenController::class, 'refundStore'])->name('refunds.store');

        // Leavers
        Route::get('/leavers', [CanteenController::class, 'leavers'])->name('leavers');
        Route::post('/leavers/check', [CanteenController::class, 'leaversCheck'])->name('leavers.check');
        Route::post('/leavers/{id}/pay-back', [CanteenController::class, 'leaversPayBack'])->name('leavers.payBack');
        Route::post('/leavers/{id}/transfer', [CanteenController::class, 'leaversTransfer'])->name('leavers.transfer');
        Route::post('/leavers/{id}/forfeit', [CanteenController::class, 'leaversForfeit'])->name('leavers.forfeit');

        // Products & Categories
        Route::get('/products', [CanteenController::class, 'products'])->name('products');
        Route::post('/products', [CanteenController::class, 'productStore'])->name('products.store');
        Route::post('/products/{id}', [CanteenController::class, 'productUpdate'])->name('products.update');
        Route::put('/products/{id}', [CanteenController::class, 'productUpdate']);
        Route::delete('/products/{id}', [CanteenController::class, 'productDestroy'])->name('products.destroy');
        Route::post('/products/{id}/toggle', [CanteenController::class, 'productToggle'])->name('products.toggle');
        Route::post('/categories', [CanteenController::class, 'categoryStore'])->name('categories.store');
        Route::post('/categories/{id}', [CanteenController::class, 'categoryUpdate'])->name('categories.update');

        // Stock
        Route::get('/stock', [CanteenController::class, 'stock'])->name('stock');
        Route::post('/stock/waste', [CanteenController::class, 'stockWaste'])->name('stock.waste');
        Route::post('/stock/transfer', [CanteenController::class, 'stockTransfer'])->name('stock.transfer');

        // Outlets & Counters
        Route::get('/outlets', [CanteenController::class, 'outlets'])->name('outlets');
        Route::post('/outlets', [CanteenController::class, 'outletStore'])->name('outlets.store');
        Route::post('/outlets/{id}/counters', [CanteenController::class, 'counterStore'])->name('counters.store');
        Route::post('/outlets/{id}/staff', [CanteenController::class, 'outletStaffStore'])->name('outlets.staff');
        Route::post('/counters/{id}', [CanteenController::class, 'counterUpdate'])->name('counters.update');

        // Shifts & Day Sheet
        Route::get('/shifts', [CanteenController::class, 'shifts'])->name('shifts');
        Route::get('/shifts/{id}', [CanteenController::class, 'shiftShow'])->name('shifts.show');
        Route::post('/shifts/{id}/close', [CanteenController::class, 'shiftClose'])->name('shifts.close');

        // Reports / Canteen 360
        Route::get('/reports', [CanteenController::class, 'reports'])->name('reports');
        Route::get('/reports/export-excel', [CanteenController::class, 'reportsExportExcel'])->name('reports.exportExcel');
        Route::get('/reports/export-pdf', [CanteenController::class, 'reportsExportPdf'])->name('reports.exportPdf');

        // Accounts
        Route::get('/accounts', [CanteenController::class, 'accounts'])->name('accounts');
        Route::post('/accounts/post', [CanteenController::class, 'accountsPost'])->name('accounts.post');

        // Settlements
        Route::get('/settlements', [CanteenController::class, 'settlements'])->name('settlements');
        Route::post('/settlements', [CanteenController::class, 'settlementStore'])->name('settlements.store');
        Route::post('/settlements/{id}/pay', [CanteenController::class, 'settlementPay'])->name('settlements.pay');

        // Settings
        Route::get('/settings', [CanteenController::class, 'settings'])->name('settings');
        Route::post('/settings', [CanteenController::class, 'settingsSave'])->name('settings.save');
        Route::put('/settings', [CanteenController::class, 'settingsSave']);

        // Guide
        Route::get('/guide', [CanteenController::class, 'guide'])->name('guide');

        // My Wallet
        Route::get('/my-wallet', [CanteenController::class, 'myWallet'])->name('myWallet');
    });

    // Online Courses & LMS Ecosystem
    Route::prefix('courses')->name('courses.')->group(function () {
        // 1. Dashboard
        Route::get('/dashboard', [CourseController::class, 'dashboard'])->name('dashboard');
        
        // 2. All Courses
        Route::get('/', [CourseController::class, 'index'])->name('index');
        Route::post('/', [CourseController::class, 'store'])->name('store');
        
        // 3. Marking Queue
        Route::get('/marking', [CourseController::class, 'marking'])->name('marking');
        Route::post('/marking/{id}', [CourseController::class, 'markSubmission'])->name('marking.grade');
        
        // 4. My Learning
        Route::get('/learn', [CourseController::class, 'learn'])->name('learn');
        
        // 5. Reports / Courses 360
        Route::get('/reports', [CourseController::class, 'reports'])->name('reports');
        Route::get('/reports/export', [CourseController::class, 'exportReports'])->name('reports.export');
        
        // 6. Certificates
        Route::get('/certificates', [CourseController::class, 'certificates'])->name('certificates');
        Route::post('/certificates/action', [CourseController::class, 'certificateAction'])->name('certificates.action');
        Route::get('/certificates/{id}/print', [CourseController::class, 'printCertificate'])->name('certificates.print');
        
        // 7. Orders & Cashier Desk
        Route::get('/orders', [CourseController::class, 'orders'])->name('orders');
        Route::get('/orders/new', [CourseController::class, 'createOrder'])->name('orders.create');
        Route::post('/orders', [CourseController::class, 'storeOrder'])->name('orders.store');
        Route::get('/orders/{id}/receipt', [CourseController::class, 'receiptOrder'])->name('orders.receipt');
        Route::post('/orders/{id}/refund', [CourseController::class, 'refundOrder'])->name('orders.refund');
        
        // 8. Coupons
        Route::get('/coupons', [CourseController::class, 'coupons'])->name('coupons');
        Route::post('/coupons', [CourseController::class, 'storeCoupon'])->name('coupons.store');
        Route::post('/coupons/{id}/toggle', [CourseController::class, 'toggleCoupon'])->name('coupons.toggle');
        Route::delete('/coupons/{id}', [CourseController::class, 'destroyCoupon'])->name('coupons.destroy');
        
        // 9. Categories
        Route::get('/categories', [CourseController::class, 'categories'])->name('categories');
        Route::post('/categories', [CourseController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [CourseController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [CourseController::class, 'destroyCategory'])->name('categories.destroy');
        
        // 10. Settings & Accounts Integration
        Route::get('/settings', [CourseController::class, 'settings'])->name('settings');
        Route::post('/settings', [CourseController::class, 'saveSettings'])->name('settings.save');
        Route::post('/settings/post-accounts', [CourseController::class, 'postAccounts'])->name('settings.postAccounts');
        
        // 11. Guide
        Route::get('/guide', [CourseController::class, 'guide'])->name('guide');
        
        // Course Builder & Lifecycle
        Route::get('/{id}/edit', [CourseController::class, 'edit'])->name('edit');
        Route::put('/{id}', [CourseController::class, 'update'])->name('update');
        Route::post('/{id}/publish', [CourseController::class, 'togglePublish'])->name('publish');
        Route::post('/{id}/duplicate', [CourseController::class, 'duplicate'])->name('duplicate');
        Route::post('/{id}/archive', [CourseController::class, 'archive'])->name('archive');
        Route::delete('/{id}', [CourseController::class, 'destroy'])->name('destroy');
        
        // Curriculum - Sections & Lessons
        Route::post('/{id}/sections', [CourseController::class, 'storeSection'])->name('sections.store');
        Route::put('/sections/{sectionId}', [CourseController::class, 'updateSection'])->name('sections.update');
        Route::delete('/sections/{sectionId}', [CourseController::class, 'destroySection'])->name('sections.destroy');
        Route::post('/{id}/lessons', [CourseController::class, 'storeLesson'])->name('lessons.store');
        Route::put('/lessons/{lessonId}', [CourseController::class, 'updateLesson'])->name('lessons.update');
        Route::delete('/lessons/{lessonId}', [CourseController::class, 'destroyLesson'])->name('lessons.destroy');
        
        // Learners Enrolment & Bulk Actions
        Route::post('/{id}/enrol', [CourseController::class, 'enrolLearners'])->name('enrol');
        Route::post('/{id}/learners/action', [CourseController::class, 'learnerAction'])->name('learners.action');
        
        // Player & Preview
        Route::get('/{id}/preview/{lessonId?}', [CourseController::class, 'preview'])->name('preview');
    });

    Route::get('/reports', [ModulesController::class, 'reports']);
});

// Public Alumni Event RSVP Portal
Route::get('/alumni-event/{token}', [AlumniController::class, 'publicEvent'])->name('alumni.public_event');
Route::post('/alumni-event/{token}', [AlumniController::class, 'storePublicRsvp'])->name('alumni.public_event.store');

