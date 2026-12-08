@extends('layouts.app')

@section('title', 'Parental Consents & Privacy — Parent Panel')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Digital Parental Consents (DPDP Act)',
        'subtitle' => 'Review and manage mandatory and optional data-processing permissions for your child.',
        'routeName' => 'portal.parent.consents',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden text-xs">
            <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-bold text-slate-900 text-sm">Consent Matrix for {{ $selectedStudent->full_name }}</h2>
                    <p class="text-[11px] text-slate-500">Statutory educational &amp; emergency medical consents are mandatory; optional permissions can be granted or withdrawn anytime.</p>
                </div>
                <a href="{{ route('privacy.notice') }}" class="text-xs font-bold text-indigo-600 hover:underline">Read School Privacy Notice</a>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($catalog as $code => $meta)
                    @php
                        $record = $consents[$code] ?? null;
                        $status = $record?->status ?? ($meta['default'] ?? 'declined');
                    @endphp
                    <div class="p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1 max-w-2xl">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-black text-slate-900 text-sm">{{ $meta['title'] }}</span>
                                @if($meta['mandatory'])
                                    <span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 font-bold text-[10px] uppercase">Mandatory</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px] uppercase">Optional</span>
                                @endif
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $status === 'granted' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $status }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-600">{{ $meta['description'] }}</p>
                            @if($record?->consented_at)
                                <div class="text-[10px] text-slate-400">Updated: {{ $record->consented_at->format('d M Y, H:i') }} ({{ $record->verification_method }})</div>
                            @elseif($record?->withdrawn_at)
                                <div class="text-[10px] text-slate-400">Withdrawn: {{ $record->withdrawn_at->format('d M Y, H:i') }}</div>
                            @endif
                        </div>

                        <div class="shrink-0 flex items-center gap-2">
                            @if($meta['mandatory'])
                                <span class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-500 font-semibold text-[11px]">Required by School</span>
                            @else
                                <form method="POST" action="{{ route('portal.parent.consents.update') }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                                    <input type="hidden" name="purpose_code" value="{{ $code }}">
                                    @if($status !== 'granted')
                                        <button type="submit" name="status" value="granted" class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition">
                                            Grant Consent
                                        </button>
                                    @else
                                        <button type="submit" name="status" value="withdrawn" class="px-3.5 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl transition">
                                            Withdraw Consent
                                        </button>
                                    @endif
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
