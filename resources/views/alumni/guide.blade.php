@extends('layouts.app')

@section('title', 'Alumni — Guide')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('alumni._nav')

    <!-- Hero Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Alumni Register & Reunions"
        title="Every Pupil Who Passed Out — In One Searchable Register"
        subtitle="When a batch passes out via year-end rollover or a Passed Out exit, each student copies onto the alumni register automatically with their photo, final class, batch, and contact details."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="alumniGuideGrad" x1="4" y1="6" x2="32" y2="30" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#4f46e5"/>
                        <stop offset="100%" stop-color="#2563eb"/>
                    </linearGradient>
                </defs>
                <path d="M18 6L4 13L18 20L32 13L18 6Z" fill="url(#alumniGuideGrad)" fill-opacity="0.16" stroke="url(#alumniGuideGrad)" stroke-width="2" stroke-linejoin="round"/>
                <path d="M9 15.5V23.5C9 26.2614 13.0294 28.5 18 28.5C22.9706 28.5 27 26.2614 27 23.5V15.5" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>
                <path d="M31 14V22" stroke="#2563eb" stroke-width="2" stroke-linecap="round"/>
                <circle cx="31" cy="24" r="1.5" fill="#d97706"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-user-graduate text-[10px] text-amber-600"></i>
                <span>Nightly Auto-Sync + Events</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('alumni.index') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-address-book text-[11px] text-indigo-600"></i>
                <span>Directory</span>
            </a>
            <a href="{{ route('alumni.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>Add Alumnus</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 4 Highlights KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
            </div>
            <div>
                <div class="text-base font-black text-indigo-700 leading-tight">Auto</div>
                <div class="text-xs text-slate-500 font-medium">From every graduating batch</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-rotate"></i>
            </div>
            <div>
                <div class="text-base font-black text-sky-700 leading-tight">Nightly</div>
                <div class="text-xs text-slate-500 font-medium">Sync, plus Sync now</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <div class="text-base font-black text-emerald-700 leading-tight">Undo-safe</div>
                <div class="text-xs text-slate-500 font-medium">Follows cancelled exits</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-file-csv"></i>
            </div>
            <div>
                <div class="text-base font-black text-amber-700 leading-tight">1-click</div>
                <div class="text-xs text-slate-500 font-medium">Filtered CSV export</div>
            </div>
        </div>
    </div>

    <!-- The Big Picture (4-Stage Flowchart) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-diagram-project"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-slate-800">The Big Picture</h2>
                    <p class="text-[11px] text-slate-500">End-to-end automated lifecycle from graduation to alumni engagement</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px] border border-indigo-100">4 Stages</span>
        </div>

        @php
            $bigPictureSteps = [
                ['num' => 1, 'icon' => 'fa-solid fa-graduation-cap', 'color' => 'bg-indigo-50 text-indigo-600', 'title' => 'Batch passes out', 'desc' => 'Year-end rollover or a Passed Out exit'],
                ['num' => 2, 'icon' => 'fa-solid fa-arrows-rotate', 'color' => 'bg-sky-50 text-sky-600', 'title' => 'Register syncs', 'desc' => 'Every night automatically, or Sync now'],
                ['num' => 3, 'icon' => 'fa-solid fa-user-pen', 'color' => 'bg-amber-50 text-amber-600', 'title' => 'Keep it current', 'desc' => 'Job, city, own phone & consent'],
                ['num' => 4, 'icon' => 'fa-solid fa-magnifying-glass', 'color' => 'bg-emerald-50 text-emerald-600', 'title' => 'Find & export', 'desc' => 'Filter by batch, class, or source'],
            ];
        @endphp

        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
            @foreach($bigPictureSteps as $st)
            <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 text-center space-y-2.5">
                <div class="flex items-center justify-between">
                    <span class="w-6 h-6 rounded-full text-white font-black text-[10px] flex items-center justify-center"
                          style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                        {{ $st['num'] }}
                    </span>
                    <i class="fa-solid fa-arrow-right text-slate-300 text-xs {{ $loop->last ? 'opacity-0' : '' }}"></i>
                </div>
                <div class="w-11 h-11 mx-auto rounded-xl {{ $st['color'] }} flex items-center justify-center text-lg">
                    <i class="{{ $st['icon'] }}"></i>
                </div>
                <div class="font-black text-slate-800 text-sm">{{ $st['title'] }}</div>
                <p class="text-[11px] text-slate-500 leading-relaxed">{{ $st['desc'] }}</p>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Main 12-Col Content: Features + Day-to-day -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: What It Does -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <div>
                        <h2 class="text-sm font-black text-slate-800">What It Does &mdash; Available Today</h2>
                        <p class="text-[11px] text-slate-500">Everything built into the Alumni Directory, Sync Engine, and Reunion Events</p>
                    </div>
                </div>
            </div>

            @php
                $features = [
                    ['icon' => 'fa-solid fa-wand-magic-sparkles', 'cls' => 'bg-indigo-50 text-indigo-600', 'title' => 'Builds itself', 'tag' => 'STAR', 'tagCls' => 'bg-amber-100 text-amber-800', 'desc' => 'Passed-out students land on the register with no typing. Their photo, last class and batch are copied across.'],
                    ['icon' => 'fa-solid fa-rotate-left', 'cls' => 'bg-emerald-50 text-emerald-600', 'title' => 'Follows undo', 'tag' => null, 'tagCls' => '', 'desc' => 'Cancel an exit or undo a graduation and the next sync takes them off. Edited profiles are archived instead of deleted.'],
                    ['icon' => 'fa-solid fa-filter', 'cls' => 'bg-sky-50 text-sky-600', 'title' => 'Search that fits a school', 'tag' => null, 'tagCls' => '', 'desc' => 'Filter by batch, last class, source and verified; search name, admission no., phone, email or employer.'],
                    ['icon' => 'fa-solid fa-door-open', 'cls' => 'bg-amber-50 text-amber-600', 'title' => 'Leavers, your choice', 'tag' => null, 'tagCls' => '', 'desc' => 'Pupils who left early wait on the Leavers tab. Add them one by one, or switch on automatic adding.'],
                    ['icon' => 'fa-solid fa-briefcase', 'cls' => 'bg-purple-50 text-purple-600', 'title' => 'Life after school', 'tag' => null, 'tagCls' => '', 'desc' => 'Track occupation, organisation, higher education and social profiles on every alumnus record.'],
                    ['icon' => 'fa-solid fa-shield-halved', 'cls' => 'bg-rose-50 text-rose-600', 'title' => 'Consent on record', 'tag' => null, 'tagCls' => '', 'desc' => 'Contact, directory and showcase permissions are stored with the exact date they were given.'],
                    ['icon' => 'fa-solid fa-heart-pulse', 'cls' => 'bg-slate-100 text-slate-600', 'title' => 'Data health', 'tag' => null, 'tagCls' => '', 'desc' => 'The dashboard highlights who has no contact info, and whose number is still a parent contact.'],
                    ['icon' => 'fa-solid fa-circle-check', 'cls' => 'bg-emerald-50 text-emerald-600', 'title' => 'Verify & archive', 'tag' => null, 'tagCls' => '', 'desc' => 'Mark profiles you have confirmed. Archive instead of deleting, and restore any time.'],
                    ['icon' => 'fa-solid fa-file-csv', 'cls' => 'bg-sky-50 text-sky-600', 'title' => 'Export CSV', 'tag' => null, 'tagCls' => '', 'desc' => 'Download the filtered directory as CSV for a reunion call list or physical mailing labels.'],
                    ['icon' => 'fa-solid fa-champagne-glasses', 'cls' => 'bg-rose-50 text-rose-600', 'title' => 'Reunions with one link', 'tag' => 'NEW', 'tagCls' => 'bg-rose-100 text-rose-700', 'desc' => 'Publish a meet, share one link in alumni WhatsApp groups, and track RSVP replies without login friction.'],
                    ['icon' => 'fa-solid fa-mobile-screen-button', 'cls' => 'bg-emerald-50 text-emerald-600', 'title' => 'Check-in desk on a phone', 'tag' => null, 'tagCls' => '', 'desc' => 'Scan entry passes alumni get when replying, search by name/mobile, or log walk-ins right at the gate.'],
                    ['icon' => 'fa-solid fa-qrcode', 'cls' => 'bg-purple-50 text-purple-600', 'title' => 'Poster & waitlist', 'tag' => null, 'tagCls' => '', 'desc' => 'Generate a printable QR poster for notice boards. When seats fill up, Going replies join a waitlist automatically.'],
                ];
            @endphp

            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                @foreach($features as $f)
                <div class="p-4 rounded-xl bg-slate-50/70 hover:bg-white border border-slate-100 hover:border-indigo-200 hover:shadow-xs transition flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-xl {{ $f['cls'] }} flex items-center justify-center text-sm shrink-0">
                        <i class="{{ $f['icon'] }}"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 mb-1">
                            <h3 class="font-extrabold text-slate-900">{{ $f['title'] }}</h3>
                            @if($f['tag'])
                                <span class="px-1.5 py-0.5 rounded text-[9px] font-black uppercase tracking-wider {{ $f['tagCls'] }}">{{ $f['tag'] }}</span>
                            @endif
                        </div>
                        <p class="text-slate-600 leading-relaxed">{{ $f['desc'] }}</p>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- Right 4 Cols: Day-to-Day Playbook & Quick Nav -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Day-to-Day Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <span class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-list-ol"></i>
                    </span>
                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block leading-none">Playbook</span>
                        <h3 class="text-sm font-black text-slate-800 mt-0.5">Day-to-Day Guide</h3>
                    </div>
                </div>

                @php
                    $daySteps = [
                        '<strong>After the year-end rollover</strong>, open the Alumni dashboard. If former pupils are waiting, press <strong>Sync now</strong> &mdash; or let the nightly sync add them.',
                        '<strong>When an alumnus gets in touch</strong>, open their profile and <strong>Edit</strong> it with their own phone, email, and career updates. Then <strong>Mark verified</strong>.',
                        '<strong>For a pupil who left with a TC</strong> and should count as alumni, open <strong>Directory &rarr; Leavers not on register</strong> and press <strong>Add to alumni</strong>.',
                        '<strong>For past batches before this system</strong>, click <strong>Add alumnus</strong> and enter their profile.',
                        '<strong>To plan a reunion</strong>, open <strong>Events &rarr; New event</strong>, press <strong>Publish</strong>, and share the link in WhatsApp groups. Export CSV gives your caterer list.',
                        '<strong>When someone replies by phone</strong>, record them under <strong>Responses &rarr; Add a response</strong>.',
                        '<strong>On event day</strong>, open <strong>Check-in &rarr; Open desk</strong> on a phone at the gate to scan passes, search names, or log walk-ins.',
                    ];
                @endphp

                <div class="p-5 space-y-3 text-xs text-slate-600">
                    @foreach($daySteps as $idx => $txt)
                    <div class="flex items-start gap-3">
                        <span class="w-6 h-6 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-black text-[11px] flex items-center justify-center shrink-0 mt-0.5">
                            {{ $idx + 1 }}
                        </span>
                        <p class="leading-relaxed">{!! $txt !!}</p>
                    </div>
                    @endforeach
                </div>
            </div>

            <!-- Quick Shortcuts -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Quick Navigation</h3>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <a href="{{ route('alumni.dashboard') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-chart-pie text-indigo-500 w-4 text-center"></i> Alumni Dashboard
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('alumni.index') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-address-book text-sky-500 w-4 text-center"></i> Alumni Directory
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('alumni.events') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-champagne-glasses text-amber-500 w-4 text-center"></i> Reunions &amp; Events
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('alumni.checkin') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-qrcode text-emerald-500 w-4 text-center"></i> Event Check-in Desk
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                </div>
            </div>

            <!-- Punchline Callout -->
            <div class="rounded-2xl border border-amber-200/80 p-4 flex items-start gap-3 text-xs text-amber-950"
                 style="background: linear-gradient(135deg, #fffbeb 0%, #fff7ed 100%);">
                <div class="w-8 h-8 rounded-xl bg-white text-amber-500 border border-amber-200 flex items-center justify-center shrink-0 shadow-2xs">
                    <i class="fa-solid fa-quote-left"></i>
                </div>
                <p class="italic font-medium leading-relaxed">
                    Every batch you graduate keeps its place in your school's story &mdash; and you can always find them again.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
