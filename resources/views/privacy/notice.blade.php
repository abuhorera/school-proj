@extends('layouts.app')

@section('title', 'Privacy Notice & DPDP / GDPR Compliance Policy')

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">
    <!-- Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 space-y-3">
            <div class="inline-flex items-center space-x-2 bg-indigo-500/20 border border-indigo-400/30 rounded-full px-3 py-1 text-xs text-indigo-200 font-semibold tracking-wide uppercase">
                <i class="fa-solid fa-shield-halved text-xs"></i>
                <span>Data Protection & Privacy Policy</span>
            </div>
            <h1 class="text-3xl font-black tracking-tight text-white">
                Digital Personal Data Protection & Privacy Notice
            </h1>
            <p class="text-indigo-200/90 text-sm max-w-3xl leading-relaxed">
                Compliant with India's <strong>Digital Personal Data Protection Act (DPDP Act) 2023</strong> and the <strong>General Data Protection Regulation (GDPR)</strong>. This notice explains how {{ $school->name ?? 'the School' }} collects, processes, protects, and retains student, guardian, and staff personal data.
            </p>
        </div>
        <div class="absolute -right-8 -bottom-10 text-white/5 text-9xl font-black pointer-events-none select-none">
            <i class="fa-solid fa-scale-balanced"></i>
        </div>
    </div>

    <!-- Overview Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-building-columns"></i>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Data Fiduciary Identity</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                {{ $school->name ?? 'School Administration' }} operates as the Data Fiduciary responsible for lawful processing under DPDP Act 2023.
            </p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-child-reaching"></i>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Protection of Minors</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Under Section 9 of DPDP Act 2023, verifiable consent is obtained from lawful parents/guardians prior to processing any child's data.
            </p>
        </div>
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-2">
            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">Data Security & Encryption</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Sensitive identifiers (National ID/Aadhaar, bank particulars) are encrypted at rest with AES-256 and masked on all views.
            </p>
        </div>
    </div>

    <!-- Lawful Purposes of Processing -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-5">
        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-lg font-black text-slate-800">Specified Purposes of Data Processing</h2>
                <p class="text-xs text-slate-500">Every processing activity is tied to an explicit, legitimate statutory or consent-based purpose.</p>
            </div>
            <span class="text-xs bg-slate-100 text-slate-700 font-bold px-3 py-1 rounded-full border border-slate-200">
                DPDP Sec. 5 & GDPR Art. 6
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($purposes as $code => $p)
            <div class="p-4 rounded-xl border {{ $p['mandatory'] ? 'border-amber-200 bg-amber-50/30' : 'border-slate-200 bg-slate-50/50' }} space-y-2">
                <div class="flex items-center justify-between">
                    <span class="font-bold text-xs text-slate-800">{{ $p['title'] }}</span>
                    @if($p['mandatory'])
                    <span class="text-[10px] font-bold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full border border-amber-300">
                        Mandatory / Statutory
                    </span>
                    @else
                    <span class="text-[10px] font-bold bg-blue-100 text-blue-800 px-2 py-0.5 rounded-full border border-blue-200">
                        Optional (Consent Driven)
                    </span>
                    @endif
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">{{ $p['description'] }}</p>
            </div>
            @endforeach
        </div>
    </div>

    <!-- Data Principal Rights Grid -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-5">
        <div class="border-b border-slate-100 pb-4">
            <h2 class="text-lg font-black text-slate-800">Rights of Students & Parents (Data Principals)</h2>
            <p class="text-xs text-slate-500">You retain comprehensive rights under Chapter III of the DPDP Act 2023 and Chapter III of GDPR.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="font-bold text-xs text-indigo-700 flex items-center space-x-1.5">
                    <i class="fa-solid fa-file-arrow-down text-xs"></i>
                    <span>Right to Access & Portability</span>
                </div>
                <p class="text-[11px] text-slate-500">Download a full machine-readable JSON copy of your personal, academic, and fee ledger history (SAR).</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="font-bold text-xs text-indigo-700 flex items-center space-x-1.5">
                    <i class="fa-solid fa-pen-to-square text-xs"></i>
                    <span>Right to Correction</span>
                </div>
                <p class="text-[11px] text-slate-500">Request updates or rectification of outdated contact, health, or demographic records.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="font-bold text-xs text-indigo-700 flex items-center space-x-1.5">
                    <i class="fa-solid fa-toggle-on text-xs"></i>
                    <span>Right to Withdraw Consent</span>
                </div>
                <p class="text-[11px] text-slate-500">Easily revoke permission for marketing media, notifications, or third-party learning apps at any time.</p>
            </div>
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-1.5">
                <div class="font-bold text-xs text-indigo-700 flex items-center space-x-1.5">
                    <i class="fa-solid fa-user-xmark text-xs"></i>
                    <span>Right to Erasure (Forgotten)</span>
                </div>
                <p class="text-[11px] text-slate-500">Request PII anonymization upon school exit, subject to statutory 7-year financial accounting retention.</p>
            </div>
        </div>
    </div>

    <!-- Grievance Redressal & DPO Contact -->
    <div class="bg-indigo-50 border border-indigo-200/80 rounded-2xl p-6 flex flex-col md:flex-row items-center justify-between gap-6">
        <div class="space-y-1.5">
            <h3 class="font-bold text-indigo-950 text-base flex items-center space-x-2">
                <i class="fa-solid fa-headset text-indigo-600"></i>
                <span>Data Protection Officer (DPO) & Grievance Redressal</span>
            </h3>
            <p class="text-xs text-indigo-800 leading-relaxed max-w-2xl">
                If you have any questions about this privacy notice, wish to exercise your rights, or have concerns regarding data handling, you may submit a formal inquiry to our designated Grievance Officer. Statutory response timeframe is within 30 days.
            </p>
        </div>
        <div class="shrink-0 flex items-center space-x-3">
            <a href="{{ route('compliance.privacy.grievances') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-5 py-2.5 rounded-xl text-xs transition shadow-sm inline-flex items-center space-x-2">
                <i class="fa-solid fa-ticket text-xs"></i>
                <span>Grievance Desk</span>
            </a>
        </div>
    </div>
</div>
@endsection
