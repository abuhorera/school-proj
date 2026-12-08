@extends('layouts.app')

@section('title', 'Transport Management Guide')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('transport.nav')

    <!-- Hero Banner -->
    <x-glass-banner
        theme="blue"
        eyebrow="Transport Fleet & Routing Engine · Telemetry v3.2"
        title="From Depot to Doorstep — Tracked, Billed & Safe"
        subtitle="Run your entire school fleet end-to-end: vehicles carry routes, routes have ordered stops, and one student assignment registers the child on the bus manifest and generates their recurring ledger fee with live GPS telemetry & 1-tap boarding."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="tsBusGrad" x1="4" y1="6" x2="32" y2="30" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#1d4ed8"/>
                        <stop offset="100%" stop-color="#0284c7"/>
                    </linearGradient>
                </defs>
                <rect x="6" y="7" width="24" height="19" rx="4" fill="url(#tsBusGrad)" fill-opacity="0.14" stroke="url(#tsBusGrad)" stroke-width="2"/>
                <path d="M6 17H30M18 7V17" stroke="#1d4ed8" stroke-width="1.8"/>
                <circle cx="11.5" cy="21.5" r="1.5" fill="#d97706"/>
                <circle cx="24.5" cy="21.5" r="1.5" fill="#d97706"/>
                <path d="M9.5 26V29M26.5 26V29" stroke="#1d4ed8" stroke-width="2.2" stroke-linecap="round"/>
                <path d="M27.5 5.5C29.7091 5.5 31.5 7.29086 31.5 9.5" stroke="#059669" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-bus text-[10px] text-amber-600"></i>
                <span>Multi-School Fleet OS</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('school.transport.vehicles') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-bus text-[11px] text-blue-600"></i>
                <span>Fleet</span>
            </a>
            <a href="{{ route('school.transport.tracking') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-satellite-dish text-[11px]"></i>
                <span>Live GPS Map</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 4 Key Highlights Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-satellite-dish"></i>
            </div>
            <div>
                <div class="text-base font-black text-amber-600 leading-tight">Live</div>
                <div class="text-xs text-slate-500 font-medium">GPS Bus Tracking</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-file-invoice-dollar"></i>
            </div>
            <div>
                <div class="text-base font-black text-emerald-600 leading-tight">Auto</div>
                <div class="text-xs text-slate-500 font-medium">Monthly Fee Billing</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-route"></i>
            </div>
            <div>
                <div class="text-base font-black text-sky-600 leading-tight">Unlimited</div>
                <div class="text-xs text-slate-500 font-medium">Routes · Stops · Fleet</div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4 flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base shrink-0">
                <i class="fa-solid fa-clipboard-user"></i>
            </div>
            <div>
                <div class="text-base font-black text-purple-600 leading-tight">1-Tap</div>
                <div class="text-xs text-slate-500 font-medium">Boarding &rarr; Attendance</div>
            </div>
        </div>
    </div>

    <!-- Quick Navigation / Table of Contents -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <div class="flex items-center space-x-2 mb-3.5">
            <i class="fa-solid fa-list-ul text-amber-500 text-xs"></i>
            <h2 class="text-xs font-black text-slate-700 uppercase tracking-wider">Table of Contents &amp; Quick Jumps</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-xs">
            <a href="#section-power" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-amber-50/70 border border-slate-100 hover:border-amber-200 text-slate-700 hover:text-amber-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-bolt text-amber-500 w-4 text-center"></i>
                <span>1. Why this module is powerful</span>
            </a>
            <a href="#section-architecture" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-indigo-50/70 border border-slate-100 hover:border-indigo-200 text-slate-700 hover:text-indigo-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-sitemap text-indigo-500 w-4 text-center"></i>
                <span>2. The Big Picture &amp; Workflow</span>
            </a>
            <a href="#section-fleet" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-blue-50/70 border border-slate-100 hover:border-blue-200 text-slate-700 hover:text-blue-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-van-shuttle text-blue-500 w-4 text-center"></i>
                <span>3. Vehicles &amp; Drivers</span>
            </a>
            <a href="#section-routes" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-emerald-50/70 border border-slate-100 hover:border-emerald-200 text-slate-700 hover:text-emerald-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-route text-emerald-500 w-4 text-center"></i>
                <span>4. Routes, Stops &amp; Runs</span>
            </a>
            <a href="#section-billing" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-rose-50/70 border border-slate-100 hover:border-rose-200 text-slate-700 hover:text-rose-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-file-invoice-dollar text-rose-500 w-4 text-center"></i>
                <span>5. Automatic Fee Billing</span>
            </a>
            <a href="#section-tracking" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-teal-50/70 border border-slate-100 hover:border-teal-200 text-slate-700 hover:text-teal-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-satellite-dish text-teal-500 w-4 text-center"></i>
                <span>6. Live Tracking &amp; Hardware</span>
            </a>
            <a href="#section-boarding" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-purple-50/70 border border-slate-100 hover:border-purple-200 text-slate-700 hover:text-purple-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-clipboard-user text-purple-500 w-4 text-center"></i>
                <span>7. Boarding &amp; Attendance</span>
            </a>
            <a href="#section-scenarios" class="px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-cyan-50/70 border border-slate-100 hover:border-cyan-200 text-slate-700 hover:text-cyan-800 font-semibold flex items-center gap-2 transition">
                <i class="fa-solid fa-shield-halved text-cyan-500 w-4 text-center"></i>
                <span>8. Real-world Scenarios</span>
            </a>
        </div>
    </div>

    <!-- Section 1: Core Value -->
    <div id="section-power" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                <i class="fa-solid fa-bolt"></i>
            </div>
            <div>
                <h2 class="text-sm font-black text-slate-800">Why this module is powerful &mdash; a lot more than a simple route list</h2>
                <p class="text-[11px] text-slate-500">Integrated accounting, GPS hardware telemetry, and student safety monitoring</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <div class="p-4 rounded-xl border border-amber-100 bg-amber-50/50 space-y-2">
                <div class="text-amber-700 font-black flex items-center gap-2">
                    <i class="fa-solid fa-link"></i>
                    <span>Automated Accounting Tie-in</span>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    No manual fee ledger entries. Assigning a child to Stop #3 immediately writes 10 or 12 monthly fee dues to their student ledger based on that stop's exact fare.
                </p>
            </div>
            <div class="p-4 rounded-xl border border-emerald-100 bg-emerald-50/50 space-y-2">
                <div class="text-emerald-700 font-black flex items-center gap-2">
                    <i class="fa-solid fa-location-arrow"></i>
                    <span>Dual Telemetry Integration</span>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    Supports physical hardware GPS OBD/wire trackers (via IMEI device pings) or smartphone GPS transmission from the driver mobile console.
                </p>
            </div>
            <div class="p-4 rounded-xl border border-indigo-100 bg-indigo-50/50 space-y-2">
                <div class="text-indigo-700 font-black flex items-center gap-2">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Child Safety &amp; Accountability</span>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    Real-time student boarding checklists guarantee school administrators and parents know the exact minute a student boarded or was marked absent at a stop.
                </p>
            </div>
        </div>
    </div>

    <!-- Section 2: Architecture & Workflow -->
    <div id="section-architecture" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2.5">
                <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                    <i class="fa-solid fa-sitemap"></i>
                </div>
                <div>
                    <h2 class="text-sm font-black text-slate-800">The Big Picture: Step-by-Step Architecture</h2>
                    <p class="text-[11px] text-slate-500">6-stage setup from vehicle onboarding to live GPS tracking</p>
                </div>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-bold text-[10px] border border-indigo-100">6 Stages</span>
        </div>
        <div class="p-6 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-center text-xs">
            <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/60">
                <div class="w-9 h-9 mx-auto rounded-full bg-slate-200 text-slate-800 flex items-center justify-center font-black mb-2">1</div>
                <div class="font-bold text-slate-900">Register Fleet</div>
                <div class="text-[11px] text-slate-500 mt-1">Buses, Vans, Capacity &amp; Drivers</div>
            </div>
            <div class="p-4 rounded-xl border border-amber-200/80 bg-amber-50/50">
                <div class="w-9 h-9 mx-auto rounded-full bg-amber-100 text-amber-800 flex items-center justify-center font-black mb-2">2</div>
                <div class="font-bold text-slate-900">Create Routes</div>
                <div class="text-[11px] text-slate-500 mt-1">Origin, Destination &amp; Bus</div>
            </div>
            <div class="p-4 rounded-xl border border-blue-200/80 bg-blue-50/50">
                <div class="w-9 h-9 mx-auto rounded-full bg-blue-100 text-blue-800 flex items-center justify-center font-black mb-2">3</div>
                <div class="font-bold text-slate-900">Define Stops</div>
                <div class="text-[11px] text-slate-500 mt-1">Sequence, timings &amp; fares</div>
            </div>
            <div class="p-4 rounded-xl border border-emerald-200/80 bg-emerald-50/50">
                <div class="w-9 h-9 mx-auto rounded-full bg-emerald-100 text-emerald-800 flex items-center justify-center font-black mb-2">4</div>
                <div class="font-bold text-slate-900">Assign Students</div>
                <div class="text-[11px] text-slate-500 mt-1">Bus pass &amp; ledger fees</div>
            </div>
            <div class="p-4 rounded-xl border border-purple-200/80 bg-purple-50/50">
                <div class="w-9 h-9 mx-auto rounded-full bg-purple-100 text-purple-800 flex items-center justify-center font-black mb-2">5</div>
                <div class="font-bold text-slate-900">Daily Trips</div>
                <div class="text-[11px] text-slate-500 mt-1">Morning &amp; afternoon runs</div>
            </div>
            <div class="p-4 rounded-xl border border-rose-200/80 bg-rose-50/50">
                <div class="w-9 h-9 mx-auto rounded-full bg-rose-100 text-rose-800 flex items-center justify-center font-black mb-2">6</div>
                <div class="font-bold text-slate-900">Live Telemetry</div>
                <div class="text-[11px] text-slate-500 mt-1">Real-time GPS &amp; boarding</div>
            </div>
        </div>
    </div>

    <!-- Step-by-Step Operational Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Vehicles & Drivers -->
        <div id="section-fleet" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col justify-between">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <span class="font-black text-sm text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-van-shuttle text-amber-500"></i>
                    <span>1. Vehicles &amp; Drivers Setup</span>
                </span>
                <a href="{{ route('school.transport.vehicles') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                    Manage &rarr;
                </a>
            </div>
            <div class="p-6 text-xs text-slate-600 space-y-3 flex-1">
                <p class="leading-relaxed">Every physical vehicle requires a registered registration number (e.g. <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800 font-mono">CG04HD7250</code>), seating capacity, insurance expiry, and driver link.</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-amber-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Vehicle Passcode:</strong> Set a 4-digit driver login PIN for the mobile terminal app.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-amber-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">GPS Device IMEI:</strong> Connect an external hardwired vehicle tracker for continuous live pings.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-amber-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Status Toggles:</strong> Switch vehicle to <em>In Service</em>, <em>On Trip</em>, or <em>Maintenance</em> to notify the watch desk.</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Routes, Stops & Scheduled Runs -->
        <div id="section-routes" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col justify-between">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <span class="font-black text-sm text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-route text-emerald-500"></i>
                    <span>2. Routes, Stops &amp; Scheduled Runs</span>
                </span>
                <a href="{{ route('school.transport.routes') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                    Manage &rarr;
                </a>
            </div>
            <div class="p-6 text-xs text-slate-600 space-y-3 flex-1">
                <p class="leading-relaxed">A <strong class="text-slate-800">Route</strong> connects multiple geographic pick-up landmarks in a specific traversal order.</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Runs / Schedules:</strong> Typically 2 runs per route &mdash; <em>Morning Inbound</em> (07:00 AM) and <em>Afternoon Outbound</em> (02:00 PM).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Stops &amp; Fares:</strong> Each stop has an arrival time and designated monthly price (e.g. Stop A: &#8377;800, Stop B: &#8377;1,200).</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Reordering:</strong> Maintain ordered sequences to calculate driver delays and route punctuality.</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Transport Fee Settings & Billing -->
        <div id="section-billing" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col justify-between">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <span class="font-black text-sm text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-file-invoice-dollar text-rose-500"></i>
                    <span>3. Transport Fee Settings &amp; Automated Billing</span>
                </span>
                <a href="{{ route('school.transport.fee-settings') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                    Settings &rarr;
                </a>
            </div>
            <div class="p-6 text-xs text-slate-600 space-y-3 flex-1">
                <p class="leading-relaxed">Transport fees are seamlessly tied to the institutional accounts ledger.</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-rose-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Auto-Billing Rule:</strong> When active, assigning a student automatically produces fee invoices for each month of the active session.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-rose-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Prorated Joining:</strong> If a student joins mid-term, the engine generates fees strictly for future months without unfair back-charges.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-rose-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Safe Cancellation:</strong> Stopping transport flags future unpaid vouchers as cancelled while preserving settled receipts.</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Live Telemetry & GPS Tracking -->
        <div id="section-tracking" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden flex flex-col justify-between">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <span class="font-black text-sm text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-satellite-dish text-teal-500"></i>
                    <span>4. Live Telemetry &amp; GPS Tracking</span>
                </span>
                <a href="{{ route('school.transport.tracking') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                    Live Map &rarr;
                </a>
            </div>
            <div class="p-6 text-xs text-slate-600 space-y-3 flex-1">
                <p class="leading-relaxed">The interactive GPS tracking canvas displays instant vehicle coordinates, ground speed, and route path.</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-teal-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Real-time Speedometer:</strong> Monitors speed violations and driver route adherence.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-teal-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Telemetry REST Endpoint:</strong> Accepts HTTP POST coordinate pings directly from GPS trackers or phones.</span>
                    </li>
                    <li class="flex items-start gap-2">
                        <i class="fa-solid fa-circle-check text-teal-500 mt-0.5 shrink-0"></i>
                        <span><strong class="text-slate-800">Live Operations Watch:</strong> Single-pane monitor showing punctuality, delays, and current bus runs.</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Section: Boarding & Attendance -->
    <div id="section-boarding" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <span class="font-black text-sm text-slate-800 flex items-center gap-2">
                <i class="fa-solid fa-clipboard-user text-purple-600"></i>
                <span>5. Boarding Register &amp; 1-Tap Attendance Sync</span>
            </span>
            <a href="{{ route('school.transport.reports.boarding') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                Boarding Register &rarr;
            </a>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-600">
            <div class="p-3.5 rounded-xl bg-purple-50/50 border border-purple-100">
                <div class="font-bold text-purple-800 mb-1">Morning Pickup Manifest</div>
                <p>Conductors/drivers check off boarded students per stop with exact timestamps synced to admin dashboards.</p>
            </div>
            <div class="p-3.5 rounded-xl bg-purple-50/50 border border-purple-100">
                <div class="font-bold text-purple-800 mb-1">Afternoon Drop Verification</div>
                <p>Track drop-off status per student and flag absent/no-show children instantly to parents &amp; front desk.</p>
            </div>
            <div class="p-3.5 rounded-xl bg-purple-50/50 border border-purple-100">
                <div class="font-bold text-purple-800 mb-1">Tamper-Proof Audit Log</div>
                <p>All boarding events are archived in the Boarding Register for safety compliance &amp; transport audits.</p>
            </div>
        </div>
    </div>

    <!-- Section 6: Real World Scenarios -->
    <div id="section-scenarios" class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-lg bg-cyan-100 text-cyan-600 flex items-center justify-center text-xs">
                <i class="fa-solid fa-lightbulb"></i>
            </div>
            <div>
                <h2 class="text-sm font-black text-slate-800">Real-World Operational Scenarios &mdash; All Fully Handled</h2>
                <p class="text-[11px] text-slate-500">How the engine keeps billing and safety records clean during everyday changes</p>
            </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="border border-slate-200/80 rounded-xl p-4 bg-slate-50/70 space-y-1.5">
                <div class="font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-right-left text-amber-500"></i>
                    <span>Student Changes Residential Address or Bus Stop</span>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    Simply edit the student's route assignment and select the new stop. The system recalculates upcoming monthly installment amounts automatically while leaving already cleared receipts unchanged.
                </p>
            </div>
            <div class="border border-slate-200/80 rounded-xl p-4 bg-slate-50/70 space-y-1.5">
                <div class="font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-wrench text-rose-500"></i>
                    <span>Vehicle Breakdown &amp; Temporary Bus Reassignment</span>
                </div>
                <p class="text-slate-600 leading-relaxed">
                    Mark the primary bus as <em>Maintenance</em> in Vehicle Management, and assign a reserve bus to the route with one click. Drivers, GPS streams, and student rosters transfer immediately.
                </p>
            </div>
        </div>
    </div>
</div>
@endsection
