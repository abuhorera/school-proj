<?php

/*
| Labels for the Audit Log screen. Models that write to the audit log use the
| App\Models\Concerns\Auditable trait.
*/

return [

    'labels' => [
        App\Models\FeePayment::class => 'Fee payment',
        App\Models\FeePaymentItem::class => 'Fee payment line',
        App\Models\StudentFeeAllocation::class => 'Student fee item',
        App\Models\FeeFineWaiver::class => 'Fine waiver',
        App\Models\FeeDiscount::class => 'Discount type',
        App\Models\CanteenWallet::class => 'Canteen wallet',
        App\Models\CanteenOrder::class => 'Canteen bill',
        App\Models\CanteenRefund::class => 'Canteen refund',
        App\Models\CanteenTopup::class => 'Wallet top-up',
        App\Models\CanteenProduct::class => 'Canteen product',
        App\Models\BankAccount::class => 'Bank account',
        App\Models\Income::class => 'Income',
        App\Models\Expense::class => 'Expense',
        App\Models\CourseOrder::class => 'Course order',
        App\Models\CourseCoupon::class => 'Course coupon',
        App\Models\InventorySale::class => 'Inventory sale',
        App\Models\SystemSetting::class => 'System setting',
        App\Models\User::class => 'User',
    ],

];
