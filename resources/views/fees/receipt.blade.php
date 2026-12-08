<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Receipt #{{ $payment->invoice_no }} - {{ $school->name }}</title>
    <!-- Local Compiled CSS -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Tailwind Engine -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; padding: 0 !important; }
            .receipt-box { border: none !important; box-shadow: none !important; width: 100% !important; max-width: 100% !important; }
            .thermal-box { width: 80mm !important; max-width: 80mm !important; margin: 0 auto !important; padding: 10px !important; }
        }
        .font-mono-tight {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            letter-spacing: -0.02em;
        }
    </style>
</head>
<body class="bg-slate-100 min-h-screen p-4 sm:p-8 flex flex-col items-center justify-start font-sans">

    <!-- Action Bar & Multi-Format Switcher (Hidden in Print) -->
    <div class="max-w-3xl w-full mb-6 no-print space-y-3">
        <div class="flex items-center justify-between">
            <a href="{{ route('fees.collect', ['admission_no' => $payment->student?->admission_no]) }}" class="inline-flex items-center space-x-1.5 text-xs text-slate-600 hover:text-slate-900 bg-white px-3.5 py-2 rounded-xl border border-slate-200 shadow-sm font-semibold transition">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Back to POS Counter</span>
            </a>
            <div class="flex items-center space-x-2">
                @if(!$payment->isVoided())
                @can('fees.collect')
                <form action="{{ route('fees.receipt.whatsapp', $payment->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center space-x-1.5 text-xs text-white bg-emerald-700 hover:bg-emerald-800 px-3.5 py-2 rounded-xl shadow-sm font-bold transition">
                        <i class="fa-brands fa-whatsapp text-sm"></i>
                        <span>Send WhatsApp PDF</span>
                    </button>
                </form>
                @endcan
                @endif
                <button onclick="window.print()" class="inline-flex items-center space-x-1.5 text-xs text-white bg-slate-900 hover:bg-slate-800 px-4 py-2 rounded-xl shadow-md font-bold transition">
                    <i class="fa-solid fa-print"></i>
                    <span>Print Receipt</span>
                </button>
            </div>
        </div>
        @if(session('success'))
            <div class="rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs px-4 py-2 font-semibold">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2 font-semibold">{{ session('error') }}</div>
        @endif

        <!-- Format Switcher Buttons -->
        <div class="bg-white p-1.5 rounded-xl border border-slate-200 shadow-xs flex items-center justify-between text-xs">
            <span class="text-slate-500 font-bold px-2 flex items-center space-x-1.5">
                <i class="fa-solid fa-sliders text-indigo-600"></i>
                <span>Receipt Print Format:</span>
            </span>
            <div class="flex space-x-1">
                <button type="button" onclick="switchFormat('voucher')" id="btn-fmt-voucher" class="px-3 py-1.5 rounded-lg font-bold bg-indigo-600 text-white shadow-xs transition">
                    Standard Voucher (A4/A5)
                </button>
                <button type="button" onclick="switchFormat('thermal')" id="btn-fmt-thermal" class="px-3 py-1.5 rounded-lg font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
                    80mm Thermal POS
                </button>
                <button type="button" onclick="switchFormat('challan')" id="btn-fmt-challan" class="px-3 py-1.5 rounded-lg font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition">
                    3-Copy Bank Challan
                </button>
            </div>
        </div>
    </div>

    <!-- FORMAT 1: STANDARD VOUCHER (A4/A5) -->
    <div id="format-voucher" class="receipt-box max-w-2xl w-full bg-white p-8 rounded-2xl border border-slate-200/80 shadow-md space-y-6">
        <!-- School Header -->
        <div class="flex items-center justify-between border-b-2 border-slate-900 pb-5">
            <div class="flex items-center space-x-4">
                <div class="w-12 h-12 rounded-xl bg-slate-900 text-white flex items-center justify-center text-xl font-black shadow-sm">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="font-black text-lg text-slate-900 tracking-tight">{{ $school->name }}</h1>
                    <p class="text-xs text-slate-500">{{ $school->address }} • Phone: {{ $school->phone }}</p>
                    <p class="text-[10px] text-slate-400">Affiliation Code: {{ $school->code }} • Session: {{ $sessionName }}</p>
                </div>
            </div>
            <div class="text-right">
                @if($payment->isVoided())
                <div class="inline-block bg-red-50 text-red-700 text-xs font-black uppercase px-2.5 py-1 rounded-md border border-red-300 shadow-2xs">
                    VOID — NOT VALID
                </div>
                <div class="text-[10px] text-red-600 mt-1 max-w-[220px] ml-auto">
                    Reverted {{ $payment->voided_at?->format('d M Y H:i') }}: {{ \App\Models\FeePayment::VOID_REASONS[$payment->void_reason] ?? $payment->void_reason }}{{ $payment->void_note ? ' — ' . $payment->void_note : '' }}
                </div>
                @else
                <div class="inline-block bg-emerald-50 text-emerald-800 text-xs font-black uppercase px-2.5 py-1 rounded-md border border-emerald-200 shadow-2xs">
                    PAID RECEIPT
                </div>
                @endif
                @if($isDuplicate)
                <div class="mt-1 inline-block bg-amber-100 text-amber-800 text-xs font-black uppercase px-2.5 py-1 rounded-md border border-amber-300" id="duplicate-mark">
                    DUPLICATE COPY
                </div>
                @endif
                <div class="text-[11px] font-mono font-bold text-slate-800 mt-1">{{ $payment->invoice_no }}</div>
                @if($payment->manual_receipt_no)
                    <div class="text-[10px] text-slate-500 font-mono">School Receipt No: {{ $payment->manual_receipt_no }}</div>
                @endif
                <div class="text-[10px] text-slate-400">Date: {{ date('d M Y', strtotime($payment->payment_date)) }}</div>
            </div>
        </div>

        <!-- Student & Bill Meta -->
        <div class="grid grid-cols-2 gap-4 text-xs bg-slate-50 p-4 rounded-xl border border-slate-100">
            <div>
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Student Name</span>
                <span class="font-bold text-slate-900 text-sm">{{ $payment->student->first_name }} {{ $payment->student->last_name }}</span>
                <span class="text-slate-500 block text-[11px] font-mono">Adm No: {{ $payment->student?->admission_no ?? '—' }}</span>
            </div>
            <div>
                <span class="text-slate-500 block text-[10px] uppercase font-bold">Class & Section</span>
                <span class="font-bold text-slate-800 text-sm">
                    {{ $payment->student?->latestEnrollment?->schoolClass?->name ?? '—' }} ({{ $payment->student?->latestEnrollment?->section?->name ?? '—' }})
                </span>
                <span class="text-slate-500 block text-[11px]">Roll No: {{ $payment->student?->roll_no ?? '—' }}</span>
            </div>
            <div>
                <span class="text-slate-500 block text-[10px] uppercase font-bold">Father's Name</span>
                <span class="font-semibold text-slate-800">{{ $payment->student?->guardian?->father_name ?? '—' }}</span>
                <span class="text-slate-500 block text-[11px] font-mono">Mobile: {{ $payment->student?->guardian?->father_phone ?? '—' }}</span>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px] uppercase font-bold">Payment Mode</span>
                <span class="font-semibold text-slate-800">{{ $payment->payment_method }}</span>
                @if(isset($splits) && $splits->count() > 0)
                    <div class="mt-1 space-y-0.5">
                        @foreach($splits as $sp)
                            <div class="text-[11px] font-mono text-slate-600">
                                <span class="font-bold text-slate-700">{{ $sp->tender_mode }}:</span> ₹{{ number_format($sp->amount, 2) }}
                                @if($sp->reference_no)<span class="text-slate-400 text-[10px]">({{ $sp->reference_no }})</span>@endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <span class="text-slate-500 block text-[11px] font-mono">Ref: {{ $payment->transaction_id ?? 'N/A' }}</span>
                @endif
            </div>
        </div>

        <!-- Itemized Fee Table -->
        <table class="w-full text-left text-xs border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px] bg-slate-50">
                    <th class="py-2.5 px-3">Description</th>
                    <th class="py-2.5 px-3 text-center">Fee Group</th>
                    <th class="py-2.5 px-3 text-right">Amount (₹)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($lines as $line)
                <tr>
                    <td class="py-3 px-3">
                        <div class="font-bold text-slate-900">{{ $line['name'] }}</div>
                        @if($loop->first && $payment->remarks)
                            <div class="text-[10px] text-slate-600">{{ $payment->remarks }}</div>
                        @endif
                    </td>
                    <td class="py-3 px-3 text-center text-slate-600 font-mono">{{ $line['group'] }}</td>
                    <td class="py-3 px-3 text-right font-black text-slate-900 text-sm font-mono">₹{{ number_format($line['amount'], 2) }}</td>
                </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-slate-900 font-bold">
                    <td colspan="2" class="py-3 px-3 text-slate-700">Total Amount Paid</td>
                    <td class="py-3 px-3 text-right text-base font-black text-emerald-700 font-mono">₹{{ number_format($payment->amount_paid, 2) }}</td>
                </tr>
            </tfoot>
        </table>
        @if($balanceAfter !== null)
            <div class="flex justify-between text-xs border border-slate-200 rounded-lg px-3 py-2 {{ $balanceAfter > 0 ? 'bg-amber-50 text-amber-900' : 'bg-emerald-50 text-emerald-900' }}" id="balance-after">
                <span class="font-semibold">Balance still due on these fees after this payment</span>
                <span class="font-mono font-black">₹{{ number_format($balanceAfter, 2) }}</span>
            </div>
        @endif

        <!-- Signatures & Footer -->
        <div class="pt-6 flex items-end justify-between text-xs text-slate-500">
            <div>
                <div class="w-32 border-b border-slate-400 mb-1"></div>
                <div class="text-[10px] uppercase font-semibold text-slate-600">Cashier / Accountant</div>
            </div>
            <div class="text-center">
                <div class="w-16 h-16 rounded-full border border-dashed border-slate-400 flex items-center justify-center text-[10px] text-slate-500 mx-auto mb-1">
                    SEAL
                </div>
                <div class="text-[9px] uppercase font-semibold text-slate-600">School Stamp</div>
            </div>
            <div class="text-right">
                <div class="w-32 border-b border-slate-400 mb-1 ml-auto"></div>
                <div class="text-[10px] uppercase font-semibold text-slate-600">Authorized Signatory</div>
            </div>
        </div>

        <div class="text-center text-[10px] text-slate-500 border-t border-slate-100 pt-3">
            This is a computer-generated official receipt. Multi School ERP v3.8.0.
        </div>
    </div>

    <!-- FORMAT 2: 80MM THERMAL POS RECEIPT (Hidden by default) -->
    <div id="format-thermal" class="thermal-box max-w-xs w-full bg-white p-5 rounded-lg border border-slate-300 shadow-md text-xs font-mono-tight space-y-3" style="display: none; width: 300px;">
        <div class="text-center border-b border-dashed border-slate-400 pb-3">
            <h2 class="font-black text-sm uppercase tracking-tight text-slate-900">{{ $school?->name ?? config('app.name') }}</h2>
            <p class="text-[10px] text-slate-600">{{ $school?->address }}</p>
            <p class="text-[10px] text-slate-600">@if($school?->phone)Ph: {{ $school->phone }}@endif</p>
            <div class="mt-2 text-[11px] font-bold uppercase bg-slate-100 py-0.5 border border-slate-300">
                ** FEE POS RECEIPT @if($payment->isVoided()) (VOID) @elseif($isDuplicate) (DUPLICATE COPY) @endif **
            </div>
        </div>

        <div class="space-y-1 text-[11px] border-b border-dashed border-slate-400 pb-2">
            <div class="flex justify-between">
                <span>Receipt:</span>
                <span class="font-bold">{{ $payment->invoice_no }}</span>
            </div>
            <div class="flex justify-between">
                <span>Date:</span>
                <span>{{ date('d/m/Y', strtotime($payment->payment_date)) }}</span>
            </div>
            <div class="flex justify-between">
                <span>Adm No:</span>
                <span class="font-bold">{{ $payment->student?->admission_no ?? '—' }}</span>
            </div>
            <div class="flex justify-between">
                <span>Student:</span>
                <span class="font-bold">{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</span>
            </div>
            <div class="flex justify-between">
                <span>Class:</span>
                <span>{{ $payment->student?->latestEnrollment?->schoolClass?->name ?? '—' }} ({{ $payment->student?->latestEnrollment?->section?->name ?? '—' }})</span>
            </div>
            <div class="flex justify-between">
                <span>Mode:</span>
                <span>{{ $payment->payment_method }}</span>
            </div>
            @if(isset($splits) && $splits->count() > 0)
                <div class="pl-2 border-l border-slate-300 my-1 space-y-0.5 text-[10px]">
                    @foreach($splits as $sp)
                        <div class="flex justify-between">
                            <span>- {{ $sp->tender_mode }}:</span>
                            <span class="font-mono">₹{{ number_format($sp->amount, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-slate-400 pb-2 text-[11px]">
            <div class="flex justify-between font-bold border-b border-slate-200 pb-1 mb-1">
                <span>Particulars</span>
                <span>Amount</span>
            </div>
            @foreach($lines as $line)
            <div class="flex justify-between">
                <span>{{ \Illuminate\Support\Str::limit($line['name'], 18, '') }}</span>
                <span class="font-bold">₹{{ number_format($line['amount'], 2) }}</span>
            </div>
            @endforeach
        </div>

        <div class="space-y-1 text-[12px] font-bold border-b-2 border-slate-900 pb-2">
            <div class="flex justify-between text-slate-900">
                <span>TOTAL PAID:</span>
                <span>₹{{ number_format($payment->amount_paid, 2) }}</span>
            </div>
        </div>

        <div class="text-center text-[10px] text-slate-600 pt-1 space-y-1">
            @if($payment->isVoided())
                <p class="font-bold text-red-700 uppercase">VOID — NOT VALID</p>
            @elseif($isDuplicate)
                <p class="font-bold text-amber-800 uppercase">DUPLICATE COPY</p>
            @endif
            <p>*** THANK YOU ***</p>
        </div>
    </div>

    <!-- FORMAT 3: 3-COPY BANK CHALLAN (Hidden by default) -->
    <div id="format-challan" class="max-w-4xl w-full bg-white p-6 rounded-2xl border border-slate-200 shadow-md text-xs space-y-4" style="display: none;">
        <div class="text-center border-b pb-2">
            <h2 class="text-base font-black text-slate-900">{{ $school?->name ?? config('app.name') }}</h2>
            <p class="text-[11px] text-slate-500">Official 3-Part Bank Deposit Challan • Session {{ $sessionName }}</p>
            @if($payment->isVoided())
                <span class="inline-block mt-1 bg-red-100 text-red-800 font-black uppercase text-[10px] px-2.5 py-0.5 rounded">VOID — NOT VALID</span>
            @elseif($isDuplicate)
                <span class="inline-block mt-1 bg-amber-100 text-amber-900 font-black uppercase text-[10px] px-2.5 py-0.5 rounded">DUPLICATE COPY</span>
            @endif
        </div>
        <div class="grid grid-cols-3 gap-4 divide-x divide-slate-200 text-[11px]">
            <!-- Copy 1: Bank Copy -->
            <div class="space-y-2 pr-3">
                <div class="bg-slate-800 text-white font-bold py-1 px-2 rounded text-center text-[10px] uppercase">
                    Bank Copy (For Bank)
                </div>
                <div>Challan No: <strong class="font-mono">{{ $payment->invoice_no }}</strong></div>
                <div>Date: <strong>{{ date('d-m-Y', strtotime($payment->payment_date)) }}</strong></div>
                <div>Student: <strong>{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</strong></div>
                <div>Adm No: <strong class="font-mono">{{ $payment->student?->admission_no ?? '—' }}</strong></div>
                <div>Class: <strong>{{ $payment->student?->latestEnrollment?->schoolClass?->name ?? '—' }}</strong></div>
                <div class="border-t pt-2 mt-2">
                    <div class="flex justify-between font-bold">
                        <span>Paid:</span>
                        <span class="text-emerald-700">₹{{ number_format($payment->amount_paid, 2) }}</span>
                    </div>
                </div>
                <div class="pt-8 text-center text-[9px] text-slate-500 border-t border-dashed">
                    Bank Cashier Signature
                </div>
            </div>

            <!-- Copy 2: School Copy -->
            <div class="space-y-2 px-3">
                <div class="bg-indigo-700 text-white font-bold py-1 px-2 rounded text-center text-[10px] uppercase">
                    School Copy (For Office)
                </div>
                <div>Challan No: <strong class="font-mono">{{ $payment->invoice_no }}</strong></div>
                <div>Date: <strong>{{ date('d-m-Y', strtotime($payment->payment_date)) }}</strong></div>
                <div>Student: <strong>{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</strong></div>
                <div>Adm No: <strong class="font-mono">{{ $payment->student?->admission_no ?? '—' }}</strong></div>
                <div>Class: <strong>{{ $payment->student?->latestEnrollment?->schoolClass?->name ?? '—' }}</strong></div>
                <div class="border-t pt-2 mt-2">
                    <div class="flex justify-between font-bold">
                        <span>Paid:</span>
                        <span class="text-emerald-700">₹{{ number_format($payment->amount_paid, 2) }}</span>
                    </div>
                </div>
                <div class="pt-8 text-center text-[9px] text-slate-500 border-t border-dashed">
                    School Accountant Signature
                </div>
            </div>

            <!-- Copy 3: Student Copy -->
            <div class="space-y-2 pl-3">
                <div class="bg-emerald-700 text-white font-bold py-1 px-2 rounded text-center text-[10px] uppercase">
                    Student Copy (For Parent)
                </div>
                <div>Challan No: <strong class="font-mono">{{ $payment->invoice_no }}</strong></div>
                <div>Date: <strong>{{ date('d-m-Y', strtotime($payment->payment_date)) }}</strong></div>
                <div>Student: <strong>{{ $payment->student?->first_name }} {{ $payment->student?->last_name }}</strong></div>
                <div>Adm No: <strong class="font-mono">{{ $payment->student?->admission_no ?? '—' }}</strong></div>
                <div>Class: <strong>{{ $payment->student?->latestEnrollment?->schoolClass?->name ?? '—' }}</strong></div>
                <div class="border-t pt-2 mt-2">
                    <div class="flex justify-between font-bold">
                        <span>Paid:</span>
                        <span class="text-emerald-700">₹{{ number_format($payment->amount_paid, 2) }}</span>
                    </div>
                </div>
                <div class="pt-8 text-center text-[9px] text-slate-500 border-t border-dashed">
                    Student / Parent Seal & Stamp
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchFormat(format) {
            document.getElementById('format-voucher').style.display = 'none';
            document.getElementById('format-thermal').style.display = 'none';
            document.getElementById('format-challan').style.display = 'none';

            var btnV = document.getElementById('btn-fmt-voucher');
            var btnT = document.getElementById('btn-fmt-thermal');
            var btnC = document.getElementById('btn-fmt-challan');

            [btnV, btnT, btnC].forEach(b => {
                b.className = 'px-3 py-1.5 rounded-lg font-bold text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition';
            });

            if (format === 'voucher') {
                document.getElementById('format-voucher').style.display = 'block';
                btnV.className = 'px-3 py-1.5 rounded-lg font-bold bg-indigo-600 text-white shadow-xs transition';
            } else if (format === 'thermal') {
                document.getElementById('format-thermal').style.display = 'block';
                btnT.className = 'px-3 py-1.5 rounded-lg font-bold bg-indigo-600 text-white shadow-xs transition';
            } else if (format === 'challan') {
                document.getElementById('format-challan').style.display = 'block';
                btnC.className = 'px-3 py-1.5 rounded-lg font-bold bg-indigo-600 text-white shadow-xs transition';
            }
        }
    </script>
</body>
</html>
