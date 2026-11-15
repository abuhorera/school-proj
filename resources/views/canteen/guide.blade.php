@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="{{ asset('css/canteen.css') }}">

<div class="content-wrapper p-4">
    <div class="container-fluid">
        @include('canteen._header', ['title' => 'Canteen Guide & Operational Manual', 'subtitle' => 'Step-by-step documentation, POS shortcuts, hardware specs, and best practices'])

        <div class="row my-4">
            <div class="col-lg-8 space-y-4">
                <!-- Section 1 -->
                <div class="card shadow-sm border-0 rounded-xl p-4">
                    <h5 class="font-bold text-slate-900 mb-3 flex items-center">
                        <span class="w-7 h-7 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center font-bold text-sm mr-2">1</span>
                        Setting Up Once
                    </h5>
                    <p class="text-sm text-slate-600 leading-relaxed mb-3">
                        Set up your physical dining halls, snack kiosks, tuckshops, and hostel mess in <b>Outlets & Cashiers</b>. Add counter registers with dedicated cash drawers and assign your cashier staff members. Define your menu categories and products with dietary indicators (Veg, Egg, Non-Veg) and optional stock tracking.
                    </p>
                    <div class="p-3 bg-slate-50 border rounded-lg text-xs text-slate-700">
                        <i class="fas fa-lightbulb text-amber-500 mr-1"></i> <b>Tip:</b> If an outlet is leased to an outside caterer (e.g. Juice Bar), set Operator to <i>Contractor</i> and enter the school commission percentage (e.g. 10%). Sales will automatically accumulate under Contractor Settlements.
                    </div>
                </div>

                <!-- Section 2 -->
                <div class="card shadow-sm border-0 rounded-xl p-4">
                    <h5 class="font-bold text-slate-900 mb-3 flex items-center">
                        <span class="w-7 h-7 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center font-bold text-sm mr-2">2</span>
                        Putting Money In (Wallet Top-ups)
                    </h5>
                    <p class="text-sm text-slate-600 leading-relaxed mb-3">
                        Wallets can be loaded through multiple channels:
                    </p>
                    <ul class="text-sm text-slate-600 space-y-1 list-disc list-inside mb-3">
                        <li><b>Office Cash Desk:</b> Accounts team or reception takes cash/cheque and adds money via <i>Campus Wallets &rarr; Top-up</i>.</li>
                        <li><b>POS Counter Quick Top-up:</b> Cashier can tap <i>Top-up</i> right on the touch POS terminal to instantly add cash while serving the student.</li>
                        <li><b>Parent App / Web Portal:</b> Parents can load funds via integrated UPI, debit/credit cards, and Net Banking.</li>
                    </ul>
                </div>

                <!-- Section 3 -->
                <div class="card shadow-sm border-0 rounded-xl p-4">
                    <h5 class="font-bold text-slate-900 mb-3 flex items-center">
                        <span class="w-7 h-7 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center font-bold text-sm mr-2">3</span>
                        Selling at the Counter (High-Speed POS)
                    </h5>
                    <p class="text-sm text-slate-600 leading-relaxed mb-3">
                        The touch terminal is engineered for lunch-rush speed (under 3 seconds per student):
                    </p>
                    <div class="grid grid-cols-2 gap-3 mb-3">
                        <div class="p-3 bg-slate-50 rounded-lg border">
                            <div class="font-bold text-xs text-slate-800 uppercase mb-1">1. Tap Items or Scan Barcode</div>
                            <div class="text-xs text-slate-500">Tap category filters or item tiles. Use a USB barcode reader for packaged snacks.</div>
                        </div>
                        <div class="col p-3 bg-slate-50 rounded-lg border">
                            <div class="font-bold text-xs text-slate-800 uppercase mb-1">2. Tap RFID Card or Search</div>
                            <div class="text-xs text-slate-500">Student taps their RFID chip card. Balance, photo, daily limit, and allergy warnings appear instantly.</div>
                        </div>
                    </div>
                </div>

                <!-- Section 4 -->
                <div class="card shadow-sm border-0 rounded-xl p-4">
                    <h5 class="font-bold text-slate-900 mb-3 flex items-center">
                        <span class="w-7 h-7 bg-indigo-100 text-indigo-700 rounded-full flex items-center justify-center font-bold text-sm mr-2">4</span>
                        Hardware Requirements & Supported Devices
                    </h5>
                    <div class="space-y-2 text-sm text-slate-600">
                        <div><b>Card Readers:</b> Any standard USB HID plug-and-play 13.56 MHz (Mifare) or 125 kHz RFID reader. No drivers needed; it simulates keyboard keystrokes.</div>
                        <div><b>Receipt Printers:</b> Any standard ESC/POS 80mm or 58mm thermal receipt printer connected via USB or network.</div>
                        <div><b>Barcode Scanners:</b> Any standard 1D/2D USB handheld or omnidirectional barcode scanner.</div>
                    </div>
                </div>
            </div>

            <!-- Right Sidebar: Quick Reference & Shortcuts -->
            <div class="col-lg-4 space-y-4">
                <div class="card shadow-sm border-0 rounded-xl p-4 bg-slate-900 text-white">
                    <h6 class="font-bold text-white mb-3 flex items-center">
                        <i class="fas fa-keyboard text-amber-400 mr-2"></i> POS Keyboard Shortcuts
                    </h6>
                    <div class="space-y-2 text-xs font-mono">
                        <div class="flex justify-between py-1 border-b border-slate-800">
                            <span class="text-slate-400">Scan Input</span>
                            <span class="bg-slate-800 px-2 py-0.5 rounded text-amber-300">Auto-focus</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800">
                            <span class="text-slate-400">Charge Wallet</span>
                            <span class="bg-slate-800 px-2 py-0.5 rounded text-amber-300">Spacebar</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800">
                            <span class="text-slate-400">Cash Payment</span>
                            <span class="bg-slate-800 px-2 py-0.5 rounded text-amber-300">Alt + C</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800">
                            <span class="text-slate-400">Clear Cart</span>
                            <span class="bg-slate-800 px-2 py-0.5 rounded text-amber-300">Esc</span>
                        </div>
                        <div class="flex justify-between py-1 border-b border-slate-800">
                            <span class="text-slate-400">Bills History</span>
                            <span class="bg-slate-800 px-2 py-0.5 rounded text-amber-300">Alt + B</span>
                        </div>
                    </div>
                </div>

                <div class="ct-box">
                    <h6 class="font-bold text-slate-800 mb-2">Need Help?</h6>
                    <p class="text-xs text-slate-500 mb-3">
                        For hardware installation questions, RFID card batch encoding, or contractor settlements support, please visit the Help Center.
                    </p>
                    <a href="{{ route('canteen.pos') }}" target="_blank" class="btn btn-solid w-100 font-bold">
                        <i class="fas fa-cash-register mr-1"></i> Open Live POS Terminal
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

