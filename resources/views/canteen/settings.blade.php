@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen Settings', 'subtitle' => 'Global cashless limits, parent permissions, POS terminal security, and receipts'])

        <form method="POST" action="{{ route('canteen.settings.save') }}">
            @csrf

            <div class="row my-4">
                <!-- Left: Limits & Operation Controls -->
                <div class="col-lg-6 mb-4 space-y-4">
                    <!-- Default Spending Limits -->
                    <div class="card shadow-sm border-0 rounded-xl p-4">
                        <h6 class="font-bold text-slate-900 mb-3 flex items-center">
                            <i class="fas fa-coins text-amber-500 mr-2"></i> Default Spending Limits
                        </h6>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Student Daily Limit (₹)</label>
                                <input type="number" step="1" name="student_daily_limit" value="{{ $settings['student_daily_limit'] ?? 200 }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Student Single Bill Limit (₹)</label>
                                <input type="number" step="1" name="student_txn_limit" value="{{ $settings['student_txn_limit'] ?? 150 }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Staff Daily Limit (₹)</label>
                                <input type="number" step="1" name="staff_daily_limit" value="{{ $settings['staff_daily_limit'] ?? 500 }}" class="form-control">
                            </div>
                            <div class="col-6">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Min Top-up Amount (₹)</label>
                                <input type="number" step="1" name="min_topup" value="{{ $settings['min_topup'] ?? 50 }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label class="text-xs text-slate-600 font-semibold uppercase">Max Wallet Balance Cap (₹)</label>
                                <input type="number" step="1" name="max_wallet_balance" value="{{ $settings['max_wallet_balance'] ?? 10000 }}" class="form-control">
                            </div>
                        </div>
                    </div>

                    <!-- Operational Permissions -->
                    <div class="card shadow-sm border-0 rounded-xl p-4">
                        <h6 class="font-bold text-slate-900 mb-3 flex items-center">
                            <i class="fas fa-toggle-on text-emerald-500 mr-2"></i> Operational Permissions
                        </h6>
                        <div class="space-y-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="counter_topups" value="1" id="ctTopups" {{ ($settings['counter_topups'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="ctTopups">Allow instant cash top-ups directly from POS Counter registers</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="online_topups" value="1" id="onlineTopups" {{ ($settings['online_topups'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="onlineTopups">Allow parents to top up wallets via Parent Mobile App / Portal</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="parent_controls" value="1" id="parentControls" {{ ($settings['parent_controls'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="parentControls">Allow parents to block specific menu items or categories for their child</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="allow_manual_lookup" value="1" id="allowManual" {{ ($settings['allow_manual_lookup'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="allowManual">Allow cashiers to manually search students by name if they forgot their RFID card</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Notifications, POS & Receipt -->
                <div class="col-lg-6 mb-4 space-y-4">
                    <!-- Notifications -->
                    <div class="card shadow-sm border-0 rounded-xl p-4">
                        <h6 class="font-bold text-slate-900 mb-3 flex items-center">
                            <i class="fas fa-bell text-blue-500 mr-2"></i> SMS & App Notifications
                        </h6>
                        <div class="space-y-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_topup" value="1" id="nTopup" {{ ($settings['notify_topup'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="nTopup">Instant notification to parents on wallet top-up receipt</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_purchase" value="1" id="nPurchase" {{ ($settings['notify_purchase'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="nPurchase">Instant purchase notification with itemized bill after every counter tap</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="notify_low_balance" value="1" id="nLow" {{ ($settings['notify_low_balance'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="nLow">Low balance alert when student wallet drops below ₹100</label>
                            </div>
                        </div>
                    </div>

                    <!-- Receipt & POS Setup -->
                    <div class="card shadow-sm border-0 rounded-xl p-4">
                        <h6 class="font-bold text-slate-900 mb-3 flex items-center">
                            <i class="fas fa-receipt text-purple-500 mr-2"></i> Thermal Receipt Setup
                        </h6>
                        <div class="mb-3">
                            <label class="text-xs text-slate-600 font-semibold uppercase">Receipt Footer Message</label>
                            <textarea name="receipt_footer" class="form-control" rows="2" placeholder="e.g. Thank you for dining with us! Have a wonderful day.">{{ $settings['receipt_footer'] ?? 'Thank you for dining with us! MultiSchool Cashless Campus.' }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="text-xs text-slate-600 font-semibold uppercase">Inventory Stop Rule</label>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="stock_block_at_zero" value="1" id="stkZero" {{ ($settings['stock_block_at_zero'] ?? 1) ? 'checked' : '' }}>
                                <label class="form-check-label text-sm text-slate-800 font-medium" for="stkZero">Block sale in POS when tracked stock reaches zero (disallow negative inventory)</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100 font-bold shadow-sm">
                        <i class="fas fa-save mr-1"></i> Save All Canteen Settings
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

