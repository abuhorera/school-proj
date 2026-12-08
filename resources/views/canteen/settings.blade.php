@extends('layouts.app')

@section('title', 'Canteen Settings')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', ['title' => 'Canteen Settings', 'subtitle' => 'Global cashless limits, parent permissions, POS terminal security, and receipts'])

    <form method="POST" action="{{ route('canteen.settings.save') }}" class="space-y-6 text-xs">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <!-- Left Col: Limits & Operational Permissions -->
            <div class="space-y-6">
                <!-- Default Spending Limits -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-coins"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Default Spending &amp; Discount Limits</h2>
                            <p class="text-[11px] text-slate-500">Global caps applied to student &amp; staff campus wallets</p>
                        </div>
                    </div>

                    <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Student Daily Limit (&#8377;)</label>
                            <input type="number" step="1" min="0" name="student_daily_limit" value="{{ $settings['student_daily_limit'] ?? 200 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Student Single Bill Limit (&#8377;)</label>
                            <input type="number" step="1" min="0" name="student_txn_limit" value="{{ $settings['student_txn_limit'] ?? 150 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Staff Daily Limit (&#8377;)</label>
                            <input type="number" step="1" min="0" name="staff_daily_limit" value="{{ $settings['staff_daily_limit'] ?? 500 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Min Top-up Amount (&#8377;)</label>
                            <input type="number" step="1" min="1" name="min_topup" value="{{ $settings['min_topup'] ?? 50 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Max Wallet Balance Cap (&#8377;)</label>
                            <input type="number" step="1" min="0" name="max_wallet_balance" value="{{ $settings['max_wallet_balance'] ?? 10000 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Max POS Discount (%)</label>
                            <input type="number" step="1" min="0" max="100" name="max_discount_pct" value="{{ $settings['max_discount_pct'] ?? 100 }}"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-800">
                        </div>
                    </div>
                </div>

                <!-- Operational Permissions -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-toggle-on"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Operational Permissions</h2>
                            <p class="text-[11px] text-slate-500">Top-ups, parent controls, and cashier counter rights</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-3">
                        <label for="ctTopups" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="counter_topups" value="0">
                            <input type="checkbox" name="counter_topups" value="1" id="ctTopups" {{ ($settings['counter_topups'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Allow instant cash top-ups directly from POS Counter registers</span>
                        </label>

                        <label for="onlineTopups" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="online_topups" value="0">
                            <input type="checkbox" name="online_topups" value="1" id="onlineTopups" {{ ($settings['online_topups'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Allow parents to top up wallets via Parent Mobile App / Portal</span>
                        </label>

                        <label for="parentControls" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="parent_controls" value="0">
                            <input type="checkbox" name="parent_controls" value="1" id="parentControls" {{ ($settings['parent_controls'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Allow parents to block specific menu items or categories for their child</span>
                        </label>

                        <label for="allowManual" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="allow_manual_lookup" value="0">
                            <input type="checkbox" name="allow_manual_lookup" value="1" id="allowManual" {{ ($settings['allow_manual_lookup'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Allow cashiers to manually search students by name if they forgot their RFID card</span>
                        </label>

                        <label for="enableCashPos" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-emerald-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="enable_cash_at_pos" value="0">
                            <input type="checkbox" name="enable_cash_at_pos" value="1" id="enableCashPos" {{ ($settings['enable_cash_at_pos'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-emerald-600 focus:ring-emerald-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Accept cash payments &amp; cash split tender at POS counters</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right Col: Notifications, POS & Receipt -->
            <div class="space-y-6">
                <!-- Notifications -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-bell"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">SMS &amp; App Notifications</h2>
                            <p class="text-[11px] text-slate-500">Real-time parent alerts for wallet activity</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-3">
                        <label for="nTopup" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-blue-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="notify_topup" value="0">
                            <input type="checkbox" name="notify_topup" value="1" id="nTopup" {{ ($settings['notify_topup'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Instant notification to parents on wallet top-up receipt</span>
                        </label>

                        <label for="nPurchase" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-blue-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="notify_purchase" value="0">
                            <input type="checkbox" name="notify_purchase" value="1" id="nPurchase" {{ ($settings['notify_purchase'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Instant purchase notification with itemized bill after every counter tap</span>
                        </label>

                        <label for="nLow" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-blue-50/30 border border-slate-200/80 cursor-pointer transition">
                            <input type="hidden" name="notify_low_balance" value="0">
                            <input type="checkbox" name="notify_low_balance" value="1" id="nLow" {{ ($settings['notify_low_balance'] ?? '1') === '1' ? 'checked' : '' }}
                                   class="mt-0.5 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                            <span class="font-semibold text-slate-700 leading-relaxed">Low balance alert when student wallet drops below &#8377;100</span>
                        </label>
                    </div>
                </div>

                <!-- Thermal Receipt & Inventory Rules -->
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div>
                            <h2 class="text-sm font-black text-slate-800">Thermal Receipt &amp; Stock Guard</h2>
                            <p class="text-[11px] text-slate-500">POS slip footer message &amp; stock / overdraft rules</p>
                        </div>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Receipt Footer Message</label>
                            <textarea name="receipt_footer" rows="2" placeholder="e.g. Thank you for dining with us! Have a wonderful day."
                                      class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition text-slate-700">{{ $settings['receipt_footer'] ?? 'Thank you for dining with us! MultiSchool Cashless Campus.' }}</textarea>
                        </div>

                        <div class="space-y-2.5 pt-2 border-t border-slate-100">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Inventory &amp; Balance Rules</label>

                            <label for="stkZero" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-purple-50/30 border border-slate-200/80 cursor-pointer transition">
                                <input type="hidden" name="stock_block_at_zero" value="0">
                                <input type="checkbox" name="stock_block_at_zero" value="1" id="stkZero"
                                       {{ (($settings['stop_sales_at_zero_stock'] ?? $settings['stock_block_at_zero'] ?? '1') === '1') ? 'checked' : '' }}
                                       class="mt-0.5 rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                                <span class="font-semibold text-slate-700 leading-relaxed">Block sale in POS when tracked stock reaches zero (disallow negative inventory)</span>
                            </label>

                            <label for="allowOverdraft" class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50/70 hover:bg-purple-50/30 border border-slate-200/80 cursor-pointer transition">
                                <input type="hidden" name="allow_overdraft" value="0">
                                <input type="checkbox" name="allow_overdraft" value="1" id="allowOverdraft"
                                       {{ ($settings['allow_overdraft'] ?? '0') === '1' ? 'checked' : '' }}
                                       class="mt-0.5 rounded text-purple-600 focus:ring-purple-500 border-slate-300">
                                <span class="font-semibold text-slate-700 leading-relaxed">Allow wallet overdraft (permit checkout even when wallet balance is insufficient)</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Save CTA -->
                <button type="submit"
                        class="w-full py-3.5 px-6 rounded-2xl font-bold text-sm text-white transition flex items-center justify-center space-x-2 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 8px 20px -4px rgba(37, 99, 235, 0.45);">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save All Canteen Settings</span>
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
