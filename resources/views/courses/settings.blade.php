@extends('layouts.app')

@section('title', 'Course Settings - Online Courses & LMS')

@section('content')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('courses._header', [
        'title' => 'LMS Policy & Accounting Settings',
        'subtitle' => 'Configure video completion thresholds, inactivity triggers, cashier ledger heads, and alerts.',
        'activeTab' => 'settings'
    ])

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
        <!-- 1. Completing Lessons & Pacing Rules -->
        <form action="{{ route('courses.settings.save') }}" method="POST"
              class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col">
            @csrf
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-stopwatch"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-800">Completing Lessons &amp; Pacing</h2>
                    <p class="text-[11px] text-slate-400">Honest progress tracking metrics and at-risk alert triggers.</p>
                </div>
            </div>

            <div class="p-6 space-y-4 text-xs flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Video Watch Required (%)</label>
                        <input type="number" name="watch_pct" value="{{ $settings['watch_pct'] ?? 90 }}" min="10" max="100"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold">
                        <p class="text-[11px] text-slate-400 mt-1">Prevents fast-forward skipping.</p>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Reading Speed (WPM)</label>
                        <input type="number" name="read_wpm" value="{{ $settings['read_wpm'] ?? 200 }}" min="50" max="500"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold">
                        <p class="text-[11px] text-slate-400 mt-1">Words per minute for articles.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Inactive Threshold (Days)</label>
                        <input type="number" name="inactive_days" value="{{ $settings['inactive_days'] ?? 7 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">Mark inactive after N days away.</p>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">At-Risk Inactivity (Days)</label>
                        <input type="number" name="at_risk_inactive_days" value="{{ $settings['at_risk_inactive_days'] ?? 14 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <p class="text-[11px] text-slate-400 mt-1">High-priority alert in reports.</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Behind Tolerance (Points)</label>
                        <input type="number" name="behind_points" value="{{ $settings['behind_points'] ?? 15 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">At-Risk Tolerance (Points)</label>
                        <input type="number" name="at_risk_behind_points" value="{{ $settings['at_risk_behind_points'] ?? 30 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>

                <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                    <input type="checkbox" name="allow_self_enrol" id="cbSelfEnrol" value="1" {{ ($settings['allow_self_enrol'] ?? '1') == '1' ? 'checked' : '' }} class="mt-0.5 rounded text-indigo-600">
                    <span class="font-bold text-slate-700 leading-snug">
                        Allow learners to self-enrol into eligible free courses from the My Learning portal
                    </span>
                </label>
            </div>

            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Tracking Settings
                </button>
            </div>
        </form>

        <!-- 2. Selling Paid Courses & General Ledger Integration -->
        <form action="{{ route('courses.settings.save') }}" method="POST"
              class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col">
            @csrf
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-3">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-cash-register"></i>
                </span>
                <div>
                    <h2 class="text-sm font-black text-slate-800">Selling Paid Courses &amp; Accounts</h2>
                    <p class="text-[11px] text-slate-400">Office cashier receipt prefix and General Ledger mapping.</p>
                </div>
            </div>

            <div class="p-6 space-y-4 text-xs flex-1">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Receipt Prefix</label>
                        <input type="text" name="receipt_prefix" value="{{ $settings['receipt_prefix'] ?? 'CRS-RCP' }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-mono font-bold">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1.5">Refund Window (Days)</label>
                        <input type="number" name="refund_window_days" value="{{ $settings['refund_window_days'] ?? 7 }}"
                               class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-bold">
                    </div>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">General Ledger Income Head</label>
                    <select name="income_head_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        @foreach($incomeHeads as $ih)
                            <option value="{{ $ih->id }}" {{ ($settings['income_head_id'] ?? '') == $ih->id ? 'selected' : '' }}>{{ $ih->name }}</option>
                        @endforeach
                    </select>
                    <p class="text-[11px] text-slate-400 mt-1">Course sales receipts are booked to this income ledger.</p>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">General Ledger Refund Expense Head</label>
                    <select name="refund_head_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        @foreach($expenseHeads as $eh)
                            <option value="{{ $eh->id }}" {{ ($settings['refund_head_id'] ?? '') == $eh->id ? 'selected' : '' }}>{{ $eh->name }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-start gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200/80 cursor-pointer">
                    <input type="checkbox" name="post_to_accounts" id="cbPostAcc" value="1" {{ ($settings['post_to_accounts'] ?? '1') == '1' ? 'checked' : '' }} class="mt-0.5 rounded text-emerald-600">
                    <span class="font-bold text-slate-700 leading-snug">
                        Automatically post paid receipts into General Ledger Accounts
                    </span>
                </label>
            </div>

            <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end">
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Selling Settings
                </button>
            </div>
        </form>
    </div>

    <!-- 3. Notifications & Engagement Configuration -->
    <form action="{{ route('courses.settings.save') }}" method="POST" id="notifications"
          class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        @csrf
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-3">
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-bell"></i>
            </span>
            <div>
                <h2 class="text-sm font-black text-slate-800">Automated LMS Notifications &amp; Engagement</h2>
                <p class="text-[11px] text-slate-400">Control learner portal alerts, grading updates, inactivity nudges, and Q&amp;A threads.</p>
            </div>
        </div>

        @php
            $toggles = [
                ['name' => 'notify_enrolled', 'id' => 'swEnrol', 'title' => 'Enrolment welcome message', 'desc' => 'Sent immediately when a student is enrolled.'],
                ['name' => 'notify_drip', 'id' => 'swDrip', 'title' => 'Section drip unlock alert', 'desc' => 'Notifies learners when scheduled chapters unlock.'],
                ['name' => 'notify_graded', 'id' => 'swGraded', 'title' => 'Grading & feedback notification', 'desc' => 'Sent once instructors evaluate assignment hand-ins.'],
                ['name' => 'notify_certificate', 'id' => 'swCert', 'title' => 'Certificate download link', 'desc' => 'Delivered automatically upon course completion.'],
                ['name' => 'notify_nudge', 'id' => 'swNudge', 'title' => 'Inactivity nudges', 'desc' => 'Gently re-engages behind or quiet learners.'],
                ['name' => 'qa_enabled', 'id' => 'swQA', 'title' => 'Learner Q&A discussions', 'desc' => 'Enable lesson discussion threads for students & staff.'],
            ];
        @endphp

        <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            @foreach($toggles as $tg)
                <label class="flex items-start justify-between gap-3 p-4 rounded-xl border border-slate-200/80 bg-slate-50/50 hover:bg-slate-50 cursor-pointer transition">
                    <div>
                        <div class="font-bold text-slate-800">{{ $tg['title'] }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ $tg['desc'] }}</div>
                    </div>
                    <div class="shrink-0 mt-0.5">
                        <input type="checkbox" name="{{ $tg['name'] }}" id="{{ $tg['id'] }}" value="1" {{ ($settings[$tg['name']] ?? '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                        <div class="w-10 h-5 bg-slate-200 peer-checked:bg-indigo-600 rounded-full relative transition after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:after:translate-x-5"></div>
                    </div>
                </label>
            @endforeach
        </div>

        <div class="px-6 py-4 bg-slate-50/70 border-t border-slate-100 flex justify-end">
            <button type="submit"
                    class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                    style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Notification Preferences
            </button>
        </div>
    </form>
</div>
@endsection
