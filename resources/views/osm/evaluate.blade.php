@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Evaluator Workbench Queue - OSM')

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    @if(session('warning'))
    <div class="p-3.5 bg-amber-50 border border-amber-200 text-amber-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-triangle-exclamation text-amber-500 text-sm"></i>
            <span>{{ session('warning') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-amber-500 hover:text-amber-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <x-glass-banner
        theme="blue"
        eyebrow="Evaluator Workbench"
        title="Marking Queue & Paper Bundles"
        subtitle="Select an assigned paper bundle below to open the interactive HTML5 marking canvas, annotate answer sheets, and tally scores live."
        icon="fa-solid fa-pen-nib"
    >
        <x-slot:actions>
            <a href="{{ route('osm.guide') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-circle-question text-[11px] text-blue-600"></i>
                <span>Guide</span>
            </a>
            <a href="{{ route('osm.sessions') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-layer-group text-[11px]"></i>
                <span>All Sessions</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
        @forelse($sessions as $sess)
            @php
                $total = $sess->total_sheets ?: 1;
                $evalCount = $sess->papers()->whereIn('status', ['Evaluated', 'Moderated'])->count();
                $pendingCount = $sess->papers()->where('status', 'Pending')->count();
                $pct = min(100, round(($evalCount / $total) * 100));
                $firstPending = $sess->papers()->where('status', 'Pending')->first();
                $firstAnyPaper = $sess->papers()->first();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition overflow-hidden flex flex-col justify-between border-t-4 {{ $pct == 100 ? 'border-t-emerald-500' : 'border-t-blue-600' }}">
                <div class="p-5 space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <a href="{{ route('osm.sessions.show', $sess->id) }}" class="text-sm font-black text-slate-900 hover:text-blue-600 transition leading-snug">
                            {{ $sess->title }}
                        </a>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black shrink-0 {{ $pct == 100 ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-50 text-blue-700 border border-blue-100' }}">
                            {{ $pct }}%
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold text-[11px]">{{ $sess->subject?->name ?? 'English Core' }}</span>
                        <span>&middot;</span>
                        <span>{{ $sess->schoolClass?->name ?? 'Class XI' }} / {{ $sess->section?->name ?? 'A' }}</span>
                    </div>

                    <div class="pt-1">
                        <div class="flex items-center justify-between text-[11px] font-bold text-slate-600 mb-1.5">
                            <span>{{ $evalCount }} / {{ $sess->total_sheets }} papers marked</span>
                            @if($pendingCount > 0)
                                <span class="text-amber-600">{{ $pendingCount }} pending</span>
                            @endif
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                            <div class="{{ $pct == 100 ? 'bg-emerald-500' : 'bg-blue-600' }} h-2 rounded-full transition-all" style="width: {{ $pct }}%;"></div>
                        </div>
                    </div>
                </div>

                <div class="px-5 py-3.5 bg-slate-50/70 border-t border-slate-100">
                    @if($pendingCount > 0 && $firstPending)
                        <a href="{{ route('osm.evaluate.canvas', $firstPending->id) }}"
                           class="w-full py-2.5 px-4 rounded-xl font-bold text-xs text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110"
                           style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                            <i class="fa-solid fa-pen-nib text-[11px]"></i>
                            <span>Evaluate ({{ $pendingCount }} pending)</span>
                        </a>
                    @elseif($firstAnyPaper)
                        <a href="{{ route('osm.evaluate.canvas', $firstAnyPaper->id) }}"
                           class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-check-double text-[11px]"></i>
                            <span>Bundle complete (Review)</span>
                        </a>
                    @else
                        <a href="{{ route('osm.sessions.show', $sess->id) }}"
                           class="w-full py-2.5 px-4 rounded-xl font-bold text-xs bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-upload text-[11px]"></i>
                            <span>Upload Answer Sheets</span>
                        </a>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-slate-100 shadow-xs py-14 text-center text-slate-400">
                <i class="fa-solid fa-clipboard-check text-4xl mb-3 block text-slate-300"></i>
                <h5 class="text-sm font-bold text-slate-600">No evaluation sessions currently queued.</h5>
            </div>
        @endforelse
    </div>
</div>
@endsection
