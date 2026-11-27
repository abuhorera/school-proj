@extends('layouts.app')

@section('title', 'Parental Consent Manager - ' . $student->full_name)

@section('content')
<div class="space-y-6 max-w-6xl mx-auto">
    <!-- Back & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center space-x-3">
            <a href="{{ route('students.show', $student->id) }}" class="w-9 h-9 rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 flex items-center justify-center transition shadow-xs">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div>
                <h1 class="text-xl font-black text-slate-800">Parental Consent Center</h1>
                <p class="text-xs text-slate-500">
                    Student: <strong class="text-slate-700">{{ $student->full_name }}</strong> (Adm No: <span class="font-mono text-blue-600 font-bold">{{ $student->admission_no }}</span>) | Class {{ $student->latestEnrollment->schoolClass->name ?? 'N/A' }}-{{ $student->latestEnrollment->section->name ?? 'A' }}
                </p>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('students.privacy.export', $student->id) }}" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold px-4 py-2 rounded-xl text-xs transition flex items-center space-x-1.5 shadow-xs">
                <i class="fa-solid fa-file-export text-xs"></i>
                <span>Download Personal Data (JSON)</span>
            </a>
        </div>
    </div>

    <!-- Alert / Legal Banner -->
    <div class="p-4 rounded-2xl bg-blue-50/80 border border-blue-200/70 text-xs text-blue-900 flex items-start space-x-3">
        <i class="fa-solid fa-shield-halved text-base text-blue-600 mt-0.5 shrink-0"></i>
        <div class="space-y-1">
            <p class="font-bold">DPDP Act 2023 (Section 9) & GDPR (Article 8) Compliance</p>
            <p class="text-blue-800/90 leading-relaxed">
                As the lawful parent or guardian of a minor child, you hold the legal authority to grant, review, or withdraw consent for non-statutory data processing purposes. Mandatory purposes are required for legitimate educational operation and cannot be uncoupled while enrolled.
            </p>
        </div>
    </div>

    <!-- Consents Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @foreach($catalog as $code => $meta)
        @php
            $consent = $consents->get($code);
            $status = $consent?->status ?? ($meta['mandatory'] ? 'granted' : 'declined');
            $isGranted = $status === 'granted';
            $isMandatory = $meta['mandatory'];
        @endphp
        <div class="bg-white rounded-2xl border {{ $isGranted ? 'border-emerald-200/90' : 'border-slate-200' }} p-6 shadow-xs flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <span class="font-mono text-[10px] text-slate-400 font-semibold tracking-wider uppercase">{{ $code }}</span>
                        <h3 class="font-bold text-sm text-slate-800">{{ $meta['title'] }}</h3>
                    </div>
                    @if($isMandatory)
                    <span class="text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300 px-2.5 py-0.5 rounded-full shrink-0">
                        Mandatory
                    </span>
                    @else
                    <span class="text-[10px] font-bold bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-0.5 rounded-full shrink-0">
                        Optional
                    </span>
                    @endif
                </div>

                <p class="text-xs text-slate-500 leading-relaxed">{{ $meta['description'] }}</p>

                <!-- Current Status Pill -->
                <div class="pt-2 flex flex-wrap items-center gap-2">
                    @if($isGranted)
                    <span class="inline-flex items-center space-x-1.5 bg-emerald-50 text-emerald-700 font-bold px-2.5 py-1 rounded-lg text-xs border border-emerald-200">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-[10px]"></i>
                        <span>Consent Granted</span>
                    </span>
                    @elseif($status === 'withdrawn')
                    <span class="inline-flex items-center space-x-1.5 bg-rose-50 text-rose-700 font-bold px-2.5 py-1 rounded-lg text-xs border border-rose-200">
                        <i class="fa-solid fa-circle-xmark text-rose-600 text-[10px]"></i>
                        <span>Consent Withdrawn</span>
                    </span>
                    @else
                    <span class="inline-flex items-center space-x-1.5 bg-slate-100 text-slate-600 font-bold px-2.5 py-1 rounded-lg text-xs border border-slate-200">
                        <i class="fa-solid fa-ban text-slate-500 text-[10px]"></i>
                        <span>Declined / Opted Out</span>
                    </span>
                    @endif

                    @if($consent?->consented_at)
                    <span class="text-[11px] text-slate-400">
                        Granted: {{ $consent->consented_at->format('d M Y') }}
                    </span>
                    @endif
                    @if($consent?->withdrawn_at)
                    <span class="text-[11px] text-rose-500 font-medium">
                        Revoked: {{ $consent->withdrawn_at->format('d M Y') }}
                    </span>
                    @endif
                </div>

                @if($consent?->verification_method)
                <div class="text-[11px] text-slate-400">
                    <i class="fa-solid fa-signature text-[9px] mr-1"></i>
                    Verification: <span class="font-mono text-slate-600">{{ str_replace('_', ' ', $consent->verification_method) }}</span>
                </div>
                @endif
            </div>

            <!-- Action Controls -->
            <div class="pt-4 border-t border-slate-100">
                @if($isMandatory)
                <div class="text-[11px] text-amber-700 font-medium bg-amber-50/50 p-2.5 rounded-xl border border-amber-200/60 flex items-center space-x-2">
                    <i class="fa-solid fa-lock text-amber-500"></i>
                    <span>Statutory requirement under Education Code. Cannot be toggled.</span>
                </div>
                @else
                <form action="{{ route('compliance.privacy.consents.update', $student->id) }}" method="POST" class="flex items-center space-x-2">
                    @csrf
                    <input type="hidden" name="purpose_code" value="{{ $code }}">
                    @if($isGranted)
                    <input type="hidden" name="status" value="withdrawn">
                    <input type="text" name="reason" placeholder="Reason for withdrawal (optional)" class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs">
                    <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold px-3 py-1.5 rounded-xl text-xs transition shrink-0">
                        Withdraw
                    </button>
                    @else
                    <input type="hidden" name="status" value="granted">
                    <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-xl text-xs transition flex items-center justify-center space-x-1.5 shadow-xs">
                        <i class="fa-solid fa-check text-xs"></i>
                        <span>Grant Parental Consent</span>
                    </button>
                    @endif
                </form>
                @endif
            </div>
        </div>
        @endforeach
    </div>
</div>
@endsection
