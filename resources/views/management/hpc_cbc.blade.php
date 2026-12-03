@extends('layouts.app')

@section('title', 'Holistic Progress Card & CBC Framework')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex items-center space-x-2">
                <span class="text-xs font-bold text-violet-600 uppercase tracking-wider">Management /</span>
                <h1 class="text-xl font-bold text-slate-900">Holistic Progress Card (HPC) & CBC Framework</h1>
            </div>
            <p class="text-xs text-slate-500">National Education Policy (NEP 2020) aligned competency strands, learning domains, and progress cards</p>
        </div>
        <div class="flex items-center space-x-2">
            <a href="{{ route('management.index') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold transition">
                <i class="fa-solid fa-arrow-left text-xs mr-1"></i> Management Hub
            </a>
        </div>
    </div>

    <!-- 4 Learning Domains -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs mb-2">
                <i class="fa-solid fa-brain"></i>
            </div>
            <h4 class="font-bold text-xs text-slate-900">Cognitive & Inquiry</h4>
            <span class="text-[10px] text-slate-400">Critical thinking, logic & scientific curiosity</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-xs mb-2">
                <i class="fa-solid fa-heart-pulse"></i>
            </div>
            <h4 class="font-bold text-xs text-slate-900">Physical & Motor Skills</h4>
            <span class="text-[10px] text-slate-400">Athletics, coordination & health habits</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center font-bold text-xs mb-2">
                <i class="fa-solid fa-palette"></i>
            </div>
            <h4 class="font-bold text-xs text-slate-900">Aesthetic & Cultural</h4>
            <span class="text-[10px] text-slate-400">Art, music, creative expression & drama</span>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-sm">
            <div class="w-8 h-8 rounded-lg bg-pink-100 text-pink-700 flex items-center justify-center font-bold text-xs mb-2">
                <i class="fa-solid fa-people-arrows"></i>
            </div>
            <h4 class="font-bold text-xs text-slate-900">Socio-Emotional Domain</h4>
            <span class="text-[10px] text-slate-400">Empathy, peer collaboration & leadership</span>
        </div>
    </div>

    <!-- Competency Matrix Table -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900 flex items-center space-x-2">
                <i class="fa-solid fa-cube text-violet-600"></i>
                <span>Active Core Competency Strands (CBSE & NEP 2020)</span>
            </h2>
            <span class="text-xs bg-violet-50 text-violet-700 font-bold px-2.5 py-0.5 rounded-full">Standard Matrix</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-bold uppercase text-[10px]">
                        {{-- The last three headings named columns this table does not
                             have: `category` was labelled "Mapped Domain",
                             `description` "Assessment Rubric", and `indicators` — a
                             JSON list of observable behaviours — "Target Grades". --}}
                        <th class="py-2.5 px-3">Ref</th>
                        <th class="py-2.5 px-3">Competency</th>
                        <th class="py-2.5 px-3">Category</th>
                        <th class="py-2.5 px-3">Definition</th>
                        <th class="py-2.5 px-3">Observable Indicators</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($competencies as $comp)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-2.5 px-3 font-mono font-bold text-violet-700">CBC-{{ str_pad($comp->id, 2, '0', STR_PAD_LEFT) }}</td>
                            <td class="py-2.5 px-3 font-bold text-slate-900">{{ $comp->name }}</td>
                            {{-- These three invented a category ("General"), a definition
                                 ("Core learning competency") and a grade range ("All
                                 Grades") for anything the school had left blank, and the
                                 last one printed `indicators` — a list — into a badge. --}}
                            <td class="py-2.5 px-3 text-slate-600">{{ $comp->category ?: '—' }}</td>
                            <td class="py-2.5 px-3 text-slate-500">{{ $comp->description ?: '—' }}</td>
                            <td class="py-2.5 px-3">
                                @if(is_array($comp->indicators) && count($comp->indicators) > 0)
                                <span class="bg-slate-100 text-slate-700 font-bold px-2 py-0.5 rounded text-[10px]" title="{{ implode(' • ', $comp->indicators) }}">
                                    {{ count($comp->indicators) }} indicator(s)
                                </span>
                                @else
                                <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-slate-400">
                                <i class="fa-solid fa-cube fa-2x mb-2 text-slate-300 block"></i>
                                No competency strands defined yet. 
                                <a href="{{ route('cbc.competencies') }}" class="text-violet-600 font-bold hover:underline ml-1">Define First Competency</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection

