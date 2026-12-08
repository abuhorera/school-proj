@extends('layouts.app')

@section('title', 'Lab Batches - Division & Stations')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Batches & Station Allocation',
        'subtitle' => 'Organise class sections into practical batches and assign students to dedicated benches or PCs.',
        'hideSetupBtn' => true
    ])

    <!-- Lab & Class Section Selector -->
    <form method="GET" action="{{ route('labs.batches') }}"
          class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
            <div class="md:col-span-5">
                <label for="fltLab" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Laboratory</label>
                <select name="lab" id="fltLab" onchange="this.form.submit()"
                        class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    @foreach($labs as $l)
                        <option value="{{ $l->id }}" {{ $selectedLabId == $l->id ? 'selected' : '' }}>{{ $l->name }} · {{ $l->code }}</option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-5">
                <label for="fltSection" class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Class Section</label>
                <select name="section" id="fltSection" onchange="this.form.submit()"
                        class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Pick a class section…</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" {{ $selectedSectionId == $sec->id ? 'selected' : '' }}>
                            {{ $sec->class->name ?? '' }} ({{ $sec->name }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-2">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <i class="fa-solid fa-filter mr-1"></i> Load Roll
                </button>
            </div>
        </div>
    </form>

    @if($selectedLab && $selectedSection)
        <!-- 4 KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Students on Roll</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $studentsOnRoll }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Stations in {{ $selectedLab->name }}</div>
                <div class="text-2xl font-black text-indigo-600 mt-1">{{ $stationsInLab }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Configured Batches</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $batchesCount }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Allocated to Batch</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $studentsInBatchCount }} / {{ $studentsOnRoll }}</div>
            </div>
        </div>

        <!-- Auto-Split & Add Batch Bar -->
        <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-xs">
            <form action="{{ route('labs.batches.split', $selectedLab->id) }}" method="POST"
                  class="flex flex-wrap items-center gap-3">
                @csrf
                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                <span class="font-black text-slate-800 inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-wand-magic-sparkles text-amber-600"></i> Quick Split:
                </span>
                <span class="text-slate-500">Divide into</span>
                <input type="number" name="count" min="1" max="6" value="2" required
                       class="w-16 text-xs py-1.5 px-2.5 rounded-xl border border-slate-200 bg-white text-center font-bold">
                <span class="text-slate-500">batches</span>
                <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 cursor-pointer ml-1">
                    <input type="checkbox" name="stations" value="1" id="chkStations" checked class="rounded text-amber-600">
                    <span>Auto-assign station numbers</span>
                </label>
                <button type="submit"
                        class="px-4 py-1.5 rounded-xl text-xs font-bold text-white cursor-pointer hover:brightness-110 transition inline-flex items-center gap-1.5"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <i class="fa-solid fa-bolt"></i> Split Students
                </button>
            </form>

            <form action="{{ route('labs.batches.add', $selectedLab->id) }}" method="POST">
                @csrf
                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                <button type="submit"
                        class="px-3.5 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-xs font-bold text-slate-700 cursor-pointer transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-plus text-indigo-600"></i> Add Single Batch
                </button>
            </form>
        </div>

        <!-- Configured Batches Chips -->
        @if($batches->count() > 0)
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-slate-500 mr-1">Configured Batches:</span>
                @foreach($batches as $b)
                    @php $bCount = $students->filter(fn($s) => ($studentAssignments[$s->id]['batch_id'] ?? null) == $b->id)->count(); @endphp
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white border border-slate-200 shadow-2xs font-bold text-slate-800">
                        <span>{{ $b->name }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px]">{{ $bCount }}</span>
                        <form action="{{ route('labs.batches.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Delete this batch?');" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-slate-400 hover:text-rose-600 cursor-pointer leading-none">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Student Assignments Table Form -->
        <form action="{{ route('labs.batches.save', $selectedLab->id) }}" method="POST">
            @csrf
            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">

            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-user-check text-indigo-600 text-sm"></i>
                        <h2 class="text-sm font-black text-slate-800">
                            Seat &amp; Station Allocation · {{ $selectedSection->class->name ?? '' }} ({{ $selectedSection->name }})
                        </h2>
                    </div>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                            style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                        <i class="fa-solid fa-floppy-disk mr-1"></i> Save Assignments
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                            <tr>
                                <th class="px-5 py-3 w-12">#</th>
                                <th class="px-4 py-3 w-24">Roll No</th>
                                <th class="px-4 py-3">Student</th>
                                <th class="px-4 py-3 w-64">Assigned Batch</th>
                                <th class="px-5 py-3 w-48">Bench / PC Station</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($students as $index => $stu)
                                @php
                                    $currBatch = $studentAssignments[$stu->id]['batch_id'] ?? null;
                                    $currStation = $studentAssignments[$stu->id]['station_no'] ?? '';
                                @endphp
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="px-5 py-3 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                                    <td class="px-4 py-3 font-black text-slate-900">{{ $stu->roll_number ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-slate-900">{{ $stu->first_name }} {{ $stu->last_name }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono">{{ $stu->admission_number }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <select name="seat[{{ $stu->id }}][batch]"
                                                class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                                            <option value="">— Unassigned —</option>
                                            @foreach($batches as $b)
                                                <option value="{{ $b->id }}" {{ $currBatch == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-5 py-3">
                                        <input type="text" name="seat[{{ $stu->id }}][station]" value="{{ $currStation }}" placeholder="e.g. Bench 2 / PC-04"
                                               class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-10 text-center text-slate-400">
                                        No active students enrolled in this section.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($students->count() > 0)
                    <div class="px-6 py-3.5 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-3">
                        <span class="text-[11px] text-slate-500">Save changes after updating batch assignments or station numbers.</span>
                        <button type="submit"
                                class="px-4 py-2 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                                style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                            <i class="fa-solid fa-floppy-disk mr-1"></i> Save Assignments
                        </button>
                    </div>
                @endif
            </div>
        </form>
    @else
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-500 flex items-center justify-center mx-auto mb-3 text-xl">
                <i class="fa-solid fa-users-gear"></i>
            </div>
            <h2 class="text-base font-black text-slate-800">Select a Lab and Class Section</h2>
            <p class="text-xs text-slate-500 mt-1 max-w-md mx-auto">
                Choose the laboratory and class section above to divide students into batches and assign benches.
            </p>
        </div>
    @endif
</div>
@endsection
