@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', $session->title . ' - Session Workbench')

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

    <!-- Hero Session Workbench Banner -->
    <x-glass-banner
        theme="blue"
        eyebrow="Session Workbench"
        :title="$session->title"
        icon="fa-solid fa-folder-open"
    >
        <x-slot:meta>
            @if($session->status == 'Completed')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                    <i class="fa-solid fa-circle-check mr-1 text-[10px]"></i> Completed
                </span>
            @elseif($session->status == 'Evaluating')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                    <i class="fa-solid fa-spinner fa-spin mr-1 text-[10px]"></i> Evaluating
                </span>
            @elseif($session->status == 'Moderation')
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-700 border border-indigo-200">
                    <i class="fa-solid fa-scale-balanced mr-1 text-[10px]"></i> Moderation
                </span>
            @else
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                    {{ $session->status }}
                </span>
            @endif
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/85 text-slate-600 border border-blue-100">
                {{ $session->subject?->name ?? 'English Core' }} &middot; {{ $session->schoolClass?->name ?? 'Class XI' }} / {{ $session->section?->name ?? 'A' }} &middot; Max {{ (int)$session->total_marks }}m &middot; {{ strtoupper(str_replace('_', ' ', $session->moderation_level)) }}
            </span>
        </x-slot:meta>

        <x-slot:actions>
            <a href="{{ route('osm.sessions.edit', $session->id) }}"
               class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-pen text-[11px]"></i>
                <span>Edit</span>
            </a>
            <a href="{{ route('osm.reports.analytics', $session->id) }}"
               class="inline-flex items-center space-x-1.5 px-3.5 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-chart-pie text-[11px]"></i>
                <span>Analytics</span>
            </a>
            <a href="{{ route('osm.reports.evaluator', $session->id) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.45);">
                <i class="fa-solid fa-user-check text-[11px]"></i>
                <span>Evaluators</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- 4 Quick Stats -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Sheets</span>
                <div class="text-2xl font-black text-slate-800 mt-0.5">{{ $session->total_sheets }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center"><i class="fa-solid fa-copy"></i></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Pending</span>
                <div class="text-2xl font-black text-amber-600 mt-0.5">{{ $session->papers()->where('status', 'Pending')->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center"><i class="fa-solid fa-hourglass-half"></i></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Evaluated</span>
                <div class="text-2xl font-black text-emerald-600 mt-0.5">{{ $session->papers()->whereIn('status', ['Evaluated', 'Moderated'])->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-check-double"></i></div>
        </div>
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs flex items-center justify-between">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600">Questions</span>
                <div class="text-2xl font-black text-blue-600 mt-0.5">{{ $session->questions->count() }}</div>
            </div>
            <div class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center"><i class="fa-solid fa-list-ol"></i></div>
        </div>
    </div>

    <!-- Setup Workbench Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 7 Cols: Question Paper & Bulk Upload -->
        <div class="lg:col-span-7 space-y-6">
            <!-- Question Paper Configuration -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <i class="fa-solid fa-file-lines text-blue-600 text-sm"></i>
                        <h3 class="text-sm font-black text-slate-800">Question Paper Configuration</h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">Max {{ (int)$session->total_marks }} Marks</span>
                </div>

                <form action="{{ route('osm.sessions.questions', $session->id) }}" method="POST" class="p-5 space-y-4 text-xs">
                    @csrf
                    <p class="text-slate-500 leading-relaxed">
                        Define each question, its full text, and maximum marks. Compulsory questions must be marked before an evaluator can finish a paper.
                    </p>

                    <div id="questionsContainer" class="space-y-3">
                        @forelse($session->questions as $idx => $q)
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 question-row space-y-2.5">
                                <input type="hidden" name="questions[{{ $idx }}][id]" value="{{ $q->id }}">
                                <div class="grid grid-cols-12 gap-2.5 items-center">
                                    <div class="col-span-3 sm:col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Q. No.</label>
                                        <input type="number" name="questions[{{ $idx }}][question_number]" value="{{ $q->question_number }}" required
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-slate-800">
                                    </div>
                                    <div class="col-span-4 sm:col-span-3">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Label</label>
                                        <input type="text" name="questions[{{ $idx }}][question_label]" value="{{ $q->question_label }}" placeholder="Q1"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-semibold text-slate-800">
                                    </div>
                                    <div class="col-span-5 sm:col-span-4">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Max Marks</label>
                                        <input type="number" step="0.5" name="questions[{{ $idx }}][max_marks]" value="{{ $q->max_marks }}" required
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-blue-700">
                                    </div>
                                    <div class="col-span-12 sm:col-span-3 flex sm:flex-col sm:items-end justify-between sm:justify-center">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase mb-1">Compulsory</span>
                                        <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-700 font-semibold">
                                            <input type="checkbox" name="questions[{{ $idx }}][is_compulsory]" value="1" {{ $q->is_compulsory ? 'checked' : '' }} class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                            <span>Yes</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <input type="text" name="questions[{{ $idx }}][question_text]" value="{{ $q->question_text }}" placeholder="Question description &amp; guidelines..."
                                           class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none text-slate-700">
                                </div>
                            </div>
                        @empty
                            <div class="p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 question-row space-y-2.5">
                                <div class="grid grid-cols-12 gap-2.5 items-center">
                                    <div class="col-span-3 sm:col-span-2">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Q. No.</label>
                                        <input type="number" name="questions[0][question_number]" value="1" required
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-slate-800">
                                    </div>
                                    <div class="col-span-4 sm:col-span-3">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Label</label>
                                        <input type="text" name="questions[0][question_label]" value="Q1"
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-semibold text-slate-800">
                                    </div>
                                    <div class="col-span-5 sm:col-span-4">
                                        <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Max Marks</label>
                                        <input type="number" step="0.5" name="questions[0][max_marks]" value="10" required
                                               class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-blue-700">
                                    </div>
                                    <div class="col-span-12 sm:col-span-3 flex sm:flex-col sm:items-end justify-between sm:justify-center">
                                        <span class="text-[10px] font-bold text-slate-500 uppercase mb-1">Compulsory</span>
                                        <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-700 font-semibold">
                                            <input type="checkbox" name="questions[0][is_compulsory]" value="1" checked class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                            <span>Yes</span>
                                        </label>
                                    </div>
                                </div>
                                <div>
                                    <input type="text" name="questions[0][question_text]" value="Comprehension question." placeholder="Question text..."
                                           class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none text-slate-700">
                                </div>
                            </div>
                        @endforelse
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <button type="button" onclick="addQuestionRow()"
                                class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-bold transition flex items-center space-x-1.5 cursor-pointer">
                            <i class="fa-solid fa-plus text-[11px]"></i>
                            <span>Add Question</span>
                        </button>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                                style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                            <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                            <span>Save Question Paper</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Bulk Upload Answer Sheets -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <i class="fa-solid fa-cloud-arrow-up text-emerald-600 text-sm"></i>
                    <h3 class="text-sm font-black text-slate-800">Bulk Upload Answer Sheets</h3>
                </div>

                <form action="{{ route('osm.sessions.upload', $session->id) }}" method="POST" enctype="multipart/form-data" class="p-5 space-y-4 text-xs">
                    @csrf
                    <p class="text-slate-500 leading-relaxed">
                        Select scanned scripts (PDF or image, &le; 20 MB each). Files are auto-matched to students when roll number or admission number appears in the filename (e.g. <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">ans_sheet_std_1.pdf</code>).
                    </p>

                    <label for="sheetFiles" class="block border-2 border-dashed border-slate-200 hover:border-emerald-400 rounded-2xl bg-slate-50/60 hover:bg-emerald-50/30 p-5 text-center cursor-pointer transition">
                        <div class="w-10 h-10 mx-auto rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-base mb-2">
                            <i class="fa-solid fa-file-pdf"></i>
                        </div>
                        <div id="selectedSheetFilesLabel" class="font-bold text-slate-700">Choose PDF / image scripts to upload</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">Supports multi-select bulk upload</div>
                        <input type="file" name="files[]" multiple id="sheetFiles" class="hidden" onchange="updateSheetFileLabel(this)">
                    </label>

                    <div class="flex justify-end">
                        <button type="submit"
                                class="px-4 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                                style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.35);">
                            <i class="fa-solid fa-upload text-[11px]"></i>
                            <span>Upload &amp; Auto-Map Sheets</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right 5 Cols: Evaluators & Allocation -->
        <div class="lg:col-span-5 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <i class="fa-solid fa-users text-sky-600 text-sm"></i>
                        <h3 class="text-sm font-black text-slate-800">Assign Evaluators</h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">{{ $session->evaluators->count() }} assigned</span>
                </div>

                <form action="{{ route('osm.sessions.assign', $session->id) }}" method="POST" class="p-5 space-y-4 text-xs">
                    @csrf
                    <p class="text-slate-500 leading-relaxed">
                        Pick staff members to evaluate papers. Unassigned papers are distributed round-robin among selected staff.
                    </p>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 max-h-56 overflow-y-auto divide-y divide-slate-100">
                        @foreach($staffList as $st)
                            <label for="staff_{{ $st->id }}" class="flex items-center gap-2.5 py-2 px-2 hover:bg-white rounded-lg cursor-pointer transition">
                                <input type="checkbox" name="staff_ids[]" value="{{ $st->id }}" id="staff_{{ $st->id }}"
                                       {{ $session->evaluators->pluck('staff_id')->contains($st->id) ? 'checked' : '' }}
                                       class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                                <div class="min-w-0">
                                    <span class="font-bold text-slate-800">{{ $st->first_name }} {{ $st->last_name }}</span>
                                    <span class="text-slate-400 text-[11px]">({{ $st->designation?->name ?? 'Faculty' }})</span>
                                </div>
                            </label>
                        @endforeach
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                            style="background: linear-gradient(135deg, #0f172a 0%, #334155 100%);">
                        <i class="fa-solid fa-user-plus text-[11px]"></i>
                        <span>Assign &amp; Distribute Papers</span>
                    </button>
                </form>
            </div>

            @if($session->evaluators->count() > 0)
                <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100">
                        <h4 class="text-xs font-black text-slate-800">Active Evaluator Allocations</h4>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs text-left">
                            <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                                <tr>
                                    <th class="py-2.5 px-4">Evaluator</th>
                                    <th class="py-2.5 px-3 text-center">Assigned</th>
                                    <th class="py-2.5 px-3 text-center">Done</th>
                                    <th class="py-2.5 px-4">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($session->evaluators as $ev)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="py-2.5 px-4 font-bold text-slate-800">{{ $ev->staff?->first_name }} {{ $ev->staff?->last_name }}</td>
                                        <td class="py-2.5 px-3 text-center font-semibold text-slate-700">{{ $ev->assigned_count }}</td>
                                        <td class="py-2.5 px-3 text-center font-bold text-emerald-600">{{ $ev->completed_count }}</td>
                                        <td class="py-2.5 px-4">
                                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold">{{ $ev->status }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Answer Scripts & Marking Roster -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center space-x-2">
                <i class="fa-solid fa-layer-group text-blue-600 text-sm"></i>
                <h3 class="text-sm font-black text-slate-800">Answer Scripts &amp; Marking Roster</h3>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-600 font-bold text-[11px]">{{ $session->papers->count() }} papers</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Script / Student</th>
                        <th class="py-3 px-4">Pages</th>
                        <th class="py-3 px-4">Evaluator</th>
                        <th class="py-3 px-4">Score</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($session->papers as $p)
                        <tr class="hover:bg-slate-50/60 transition">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900">
                                    {{ $session->anonymous_mode ? $p->anonymous_code : ($p->student?->first_name . ' ' . $p->student?->last_name) }}
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $p->original_file_name ?? 'scanned_paper.pdf' }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-semibold text-[10px]">{{ $p->page_count }} page(s)</span>
                            </td>
                            <td class="py-3 px-4">
                                @if($p->evaluator)
                                    <span class="font-bold text-slate-700 inline-flex items-center space-x-1">
                                        <i class="fa-solid fa-user-circle text-slate-400"></i>
                                        <span>{{ $p->evaluator->first_name }} {{ $p->evaluator->last_name }}</span>
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[10px]">Unassigned</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-black {{ $p->status == 'Evaluated' || $p->status == 'Moderated' ? 'text-emerald-600' : 'text-slate-500' }}">
                                    {{ $p->total_score }} / {{ (int)$session->total_marks }}
                                </span>
                                @if($p->is_moderated)
                                    <span class="block text-[10px] text-sky-600 font-semibold">(Mod: {{ $p->moderated_score }})</span>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                @if($p->status == 'Evaluated')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i> Evaluated</span>
                                @elseif($p->status == 'Moderated')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700"><i class="fa-solid fa-scale-balanced mr-1"></i> Moderated</span>
                                @elseif($p->status == 'Rejected')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700"><i class="fa-solid fa-circle-xmark mr-1"></i> Rejected</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600"><i class="fa-solid fa-hourglass-start mr-1"></i> Pending</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('osm.evaluate.canvas', $p->id) }}"
                                   class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center space-x-1">
                                    <i class="fa-solid fa-pen-nib text-[10px]"></i>
                                    <span>Mark Script</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                No answer scripts uploaded yet. Use the upload box above.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function updateSheetFileLabel(input) {
        const label = document.getElementById('selectedSheetFilesLabel');
        if (!input.files || input.files.length === 0) {
            label.innerText = 'Choose PDF / image scripts to upload';
        } else if (input.files.length === 1) {
            label.innerText = input.files[0].name;
        } else {
            label.innerText = input.files.length + ' files selected for upload';
        }
    }

    function addQuestionRow() {
        const container = document.getElementById('questionsContainer');
        const rows = container.querySelectorAll('.question-row');
        const nextIdx = rows.length;
        const nextNum = nextIdx + 1;

        const div = document.createElement('div');
        div.className = 'p-3.5 rounded-xl bg-slate-50/80 border border-slate-200/80 question-row space-y-2.5';
        div.innerHTML = `
            <div class="grid grid-cols-12 gap-2.5 items-center">
                <div class="col-span-3 sm:col-span-2">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Q. No.</label>
                    <input type="number" name="questions[${nextIdx}][question_number]" value="${nextNum}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-slate-800" required>
                </div>
                <div class="col-span-4 sm:col-span-3">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Label</label>
                    <input type="text" name="questions[${nextIdx}][question_label]" value="Q${nextNum}" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-semibold text-slate-800">
                </div>
                <div class="col-span-5 sm:col-span-4">
                    <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Max Marks</label>
                    <input type="number" step="0.5" name="questions[${nextIdx}][max_marks]" value="10" class="w-full px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none font-bold text-blue-700" required>
                </div>
                <div class="col-span-12 sm:col-span-3 flex sm:flex-col sm:items-end justify-between sm:justify-center">
                    <span class="text-[10px] font-bold text-slate-500 uppercase mb-1">Compulsory</span>
                    <label class="inline-flex items-center space-x-1.5 cursor-pointer text-slate-700 font-semibold">
                        <input type="checkbox" name="questions[${nextIdx}][is_compulsory]" value="1" checked class="rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                        <span>Yes</span>
                    </label>
                </div>
            </div>
            <div>
                <input type="text" name="questions[${nextIdx}][question_text]" value="" class="w-full px-3 py-1.5 rounded-lg border border-slate-200 bg-white focus:border-blue-400 outline-none text-slate-700" placeholder="Question description &amp; guidelines...">
            </div>
        `;
        container.appendChild(div);
    }
</script>
@endsection
