@extends('layouts.app')

@section('title', 'Log a Practical - Labs')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Log a Practical Session',
        'subtitle' => 'Record an experiment completed in a lab with attendance and topic notes.',
        'hideSetupBtn' => true
    ])

    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-plus"></i>
                </span>
                <h2 class="text-sm font-black text-slate-800">Practical Session Details</h2>
            </div>
            <a href="{{ route('labs.sessions') }}"
               class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Register
            </a>
        </div>

        <form action="{{ route('labs.sessions.store') }}" method="POST" class="p-6 space-y-5 text-xs">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Laboratory <span class="text-rose-500">*</span></label>
                    <select name="lab_profile_id" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        @foreach($labs as $l)
                            <option value="{{ $l->id }}" {{ $selectedLabId == $l->id ? 'selected' : '' }}>
                                {{ $l->name }} ({{ $l->code }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Session Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="session_date" value="{{ date('Y-m-d') }}" required
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">From Time</label>
                    <input type="time" name="start_time" value="10:00"
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">To Time</label>
                    <input type="time" name="end_time" value="10:45"
                           class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50">
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-bold text-slate-700 mb-1.5">Teacher In-Charge</label>
                    <select name="staff_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Pick teacher…</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}">{{ $t->first_name }} {{ $t->last_name }} · {{ $t->designation }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Class Section</label>
                    <select name="section_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Pick class…</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}">{{ $sec->class->name ?? '' }} ({{ $sec->name }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Batch</label>
                    <select name="lab_batch_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">All / Entire class</option>
                        @foreach($batches as $b)
                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Subject</label>
                    <select name="subject_id" class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="">Pick subject…</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="md:col-span-3">
                    <label class="block font-bold text-slate-700 mb-1.5">Experiment / Topic <span class="text-rose-500">*</span></label>
                    <input type="text" name="experiment" required placeholder="e.g. Verification of Ohm's Law with Voltmeter and Ammeter"
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Students Present</label>
                    <input type="number" name="present_count" min="0" value="20"
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 font-bold">
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Observations / Notes</label>
                <textarea name="notes" rows="3" placeholder="Key outcomes, student performance, equipment remarks..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('labs.sessions') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-check mr-1.5"></i> Log Practical
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
