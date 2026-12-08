@extends('layouts.app')

@section('title', 'Canteen Guide & Operational Manual')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="px-4 py-3 space-y-6">
    @include('canteen._header', [
        'title' => 'Canteen Guide & Operational Manual',
        'subtitle' => 'Step-by-step documentation, POS shortcuts, hardware specs, and best practices'
    ])

    <!-- Hero Operational Guide Banner -->
    <x-glass-banner
        theme="indigo"
        eyebrow="Cashless Campus SOP & POS Manual"
        title="Under 3-Second Tap Checkout — Wallets, RFID, Stock & Ledger"
        subtitle="Configure outlets and counters once, fund campus wallets via cash desk or parent portal, serve students via RFID/barcode touch POS, and settle contractor payouts automatically."
    >
        <x-slot:iconSvg>
            <svg class="w-8 h-8" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="ctGuideGrad" x1="5" y1="5" x2="31" y2="31" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#4f46e5"/>
                        <stop offset="100%" stop-color="#2563eb"/>
                    </linearGradient>
                </defs>
                <rect x="6" y="7" width="24" height="17" rx="3" fill="url(#ctGuideGrad)" fill-opacity="0.14" stroke="url(#ctGuideGrad)" stroke-width="2"/>
                <path d="M10 29H26M14 24V29M22 24V29" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>
                <path d="M12 13H19M12 17H16" stroke="#4f46e5" stroke-width="2" stroke-linecap="round"/>
                <circle cx="24" cy="15.5" r="2.5" fill="#f59e0b"/>
            </svg>
        </x-slot:iconSvg>

        <x-slot:meta>
            <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                <i class="fa-solid fa-wifi text-[10px] text-amber-600"></i>
                <span>RFID + Barcode + ESC/POS</span>
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('canteen.wallets') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-wallet text-[11px] text-indigo-600"></i>
                <span>Campus Wallets</span>
            </a>
            <a href="{{ route('canteen.pos') }}" target="_blank"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(234, 88, 12, 0.4);">
                <i class="fa-solid fa-cash-register text-[11px]"></i>
                <span>Open Live POS</span>
                <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Main 12-Col Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Section 1: Setting Up Once -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-3">
                        <span class="w-7 h-7 rounded-full text-white flex items-center justify-center font-black text-xs shrink-0"
                              style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">1</span>
                        <h2 class="text-sm font-black text-slate-800">Setting Up Once</h2>
                    </div>
                    <a href="{{ route('canteen.outlets') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                        Outlets &amp; Cashiers &rarr;
                    </a>
                </div>
                <div class="p-6 space-y-4 text-xs text-slate-600">
                    <p class="leading-relaxed">
                        Set up your physical dining halls, snack kiosks, tuckshops, and hostel mess in <strong class="text-slate-800">Outlets &amp; Cashiers</strong>. Add counter registers with dedicated cash drawers and assign your cashier staff members. Define your menu categories and products with dietary indicators (Veg, Egg, Non-Veg) and optional stock tracking.
                    </p>
                    <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/80 text-amber-950 flex items-start gap-2.5">
                        <i class="fa-solid fa-lightbulb text-amber-500 mt-0.5 shrink-0"></i>
                        <div class="leading-relaxed">
                            <strong>Tip:</strong> If an outlet is leased to an outside caterer (e.g. Juice Bar), set Operator to <em>Contractor</em> and enter the school commission percentage (e.g. 10%). Sales will automatically accumulate under Contractor Settlements.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 2: Putting Money In (Wallet Top-ups) -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-3">
                        <span class="w-7 h-7 rounded-full text-white flex items-center justify-center font-black text-xs shrink-0"
                              style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">2</span>
                        <h2 class="text-sm font-black text-slate-800">Putting Money In (Wallet Top-ups)</h2>
                    </div>
                    <a href="{{ route('canteen.topups') }}" class="px-3 py-1 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                        Top-ups Ledger &rarr;
                    </a>
                </div>
                <div class="p-6 space-y-3 text-xs text-slate-600">
                    <p>Wallets can be loaded through multiple channels:</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-building-columns text-indigo-600"></i>
                                <span>Office Cash Desk</span>
                            </div>
                            <p class="text-[11px] text-slate-500 leading-relaxed">Accounts team or reception takes cash/cheque and adds money via <em>Campus Wallets &rarr; Top-up</em>.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-cash-register text-amber-600"></i>
                                <span>POS Quick Top-up</span>
                            </div>
                            <p class="text-[11px] text-slate-500 leading-relaxed">Cashier taps <em>Top-up</em> right on the POS terminal to instantly add cash while serving the student.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1">
                            <div class="font-extrabold text-slate-800 flex items-center gap-1.5">
                                <i class="fa-solid fa-mobile-screen text-emerald-600"></i>
                                <span>Parent Web Portal</span>
                            </div>
                            <p class="text-[11px] text-slate-500 leading-relaxed">Parents submit online recharge requests via integrated UPI, cards, and Net Banking.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 3: Selling at the Counter (High-Speed POS) -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-3">
                        <span class="w-7 h-7 rounded-full text-white flex items-center justify-center font-black text-xs shrink-0"
                              style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">3</span>
                        <h2 class="text-sm font-black text-slate-800">Selling at the Counter (High-Speed POS)</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px]">Under 3s / student</span>
                </div>
                <div class="p-6 space-y-4 text-xs text-slate-600">
                    <p>The touch terminal is engineered for lunch-rush speed (under 3 seconds per student):</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-indigo-50/50 border border-indigo-100 space-y-1.5">
                            <div class="font-black text-[11px] text-indigo-800 uppercase tracking-wider">1. Tap Items or Scan Barcode</div>
                            <p class="text-slate-600 leading-relaxed">Tap category filters or item tiles. Use a USB barcode reader for packaged snacks and beverages.</p>
                        </div>
                        <div class="p-4 rounded-xl bg-amber-50/50 border border-amber-100 space-y-1.5">
                            <div class="font-black text-[11px] text-amber-800 uppercase tracking-wider">2. Tap RFID Card or Search</div>
                            <p class="text-slate-600 leading-relaxed">Student taps their RFID chip card. Balance, photo, daily limit, and allergy warnings appear instantly.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section 4: Hardware Requirements -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-3">
                    <span class="w-7 h-7 rounded-full text-white flex items-center justify-center font-black text-xs shrink-0"
                          style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">4</span>
                    <h2 class="text-sm font-black text-slate-800">Hardware Requirements &amp; Supported Devices</h2>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-slate-600">
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1.5">
                        <div class="font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-id-card text-indigo-600"></i>
                            <span>Card Readers</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">Standard USB HID plug-and-play 13.56 MHz (Mifare) or 125 kHz RFID readers. Zero drivers needed.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1.5">
                        <div class="font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-print text-sky-600"></i>
                            <span>Receipt Printers</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">Standard ESC/POS 80mm or 58mm thermal receipt printer connected via USB or LAN.</p>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/80 space-y-1.5">
                        <div class="font-extrabold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-barcode text-emerald-600"></i>
                            <span>Barcode Scanners</span>
                        </div>
                        <p class="text-[11px] leading-relaxed">Standard 1D/2D USB handheld or omnidirectional desktop barcode scanner (keyboard wedge mode).</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right 4 Columns -->
        <div class="lg:col-span-4 space-y-6">
            <!-- POS Keyboard Shortcuts -->
            <div class="rounded-2xl bg-slate-900 text-white p-5 shadow-md border border-slate-800">
                <h3 class="text-xs font-black uppercase tracking-wider text-white mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-keyboard text-amber-400"></i>
                    <span>POS Workflow &amp; Scanner Tips</span>
                </h3>
                <div class="space-y-2.5 text-xs font-mono">
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400 font-sans">Scan Input</span>
                        <span class="bg-slate-800 px-2.5 py-0.5 rounded text-amber-300 font-bold">Auto-focus</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400 font-sans">Submit Barcode / ID</span>
                        <span class="bg-slate-800 px-2.5 py-0.5 rounded text-amber-300 font-bold">Enter</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400 font-sans">Dropdown Results</span>
                        <span class="bg-slate-800 px-2.5 py-0.5 rounded text-amber-300 font-bold">&uarr; / &darr;</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400 font-sans">Close Modal / Dropdown</span>
                        <span class="bg-slate-800 px-2.5 py-0.5 rounded text-amber-300 font-bold">Esc</span>
                    </div>
                </div>
            </div>

            <!-- Quick Shortcuts -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100">
                    <h3 class="text-xs font-black text-slate-800 uppercase tracking-wider">Quick Module Links</h3>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <a href="{{ route('canteen.outlets') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-store text-indigo-500 w-4 text-center"></i> Outlets &amp; Cashiers
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('canteen.products') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-utensils text-amber-500 w-4 text-center"></i> Menu &amp; Products
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('canteen.shifts') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-clock text-emerald-500 w-4 text-center"></i> Shifts &amp; Z Reports
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                    <a href="{{ route('canteen.settings') }}" class="px-5 py-3 flex items-center justify-between hover:bg-indigo-50/40 transition group">
                        <span class="font-bold text-slate-700 group-hover:text-indigo-700 flex items-center gap-2.5">
                            <i class="fa-solid fa-gear text-slate-500 w-4 text-center"></i> Canteen Settings
                        </span>
                        <i class="fa-solid fa-chevron-right text-[10px] text-slate-300 group-hover:text-indigo-500"></i>
                    </a>
                </div>
            </div>

            <!-- Need Help Card -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 space-y-3 text-xs">
                <h3 class="text-sm font-black text-slate-800">Need Help?</h3>
                <p class="text-slate-500 leading-relaxed">
                    For hardware installation questions, RFID card batch encoding, or contractor settlements support, review your outlet &amp; shift settings or launch the live terminal.
                </p>
                <a href="{{ route('canteen.pos') }}" target="_blank"
                   class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-2 hover:brightness-110"
                   style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 6px 14px -3px rgba(234, 88, 12, 0.4);">
                    <i class="fa-solid fa-cash-register"></i>
                    <span>Open Live POS Terminal</span>
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
