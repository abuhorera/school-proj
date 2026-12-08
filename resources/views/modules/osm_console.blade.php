@extends('layouts.app')

@section('title', 'On-Screen Marking (OSM)')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="text-xs font-semibold text-rose-600 uppercase tracking-wider mb-1">OSM Digital Evaluation</div>
            <h1 class="text-2xl font-bold text-slate-800">On-Screen Marking (OSM) Console</h1>
            <p class="text-xs text-slate-500 mt-1">Digital evaluation of scanned answer scripts with blind double-marking and rubric annotations.</p>
        </div>
    </div>

    <x-glass-banner
        theme="purple"
        eyebrow="Digital Evaluation Active"
        title="CBSE Pattern On-Screen Marking Suite"
        subtitle="Scan, upload, and digitally evaluate student physical answer booklets. Evaluators can annotate tick marks, crosses, step marks, and rubric scores with automated reconciliation."
        icon="fa-solid fa-pen-ruler"
    >
        <x-slot:actions>
            <button type="button" onclick="alert('Starting evaluation session')" class="inline-flex items-center space-x-1.5 font-bold text-xs px-5 py-2.5 rounded-full hover:brightness-110 transition cursor-pointer whitespace-nowrap" style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%); color: #ffffff; box-shadow: 0 8px 20px -4px rgba(225, 29, 72, 0.45);">
                <i class="fa-solid fa-play text-[10px]"></i>
                <span>Launch Evaluator Workspace</span>
            </button>
        </x-slot:actions>
    </x-glass-banner>
</div>
@endsection

