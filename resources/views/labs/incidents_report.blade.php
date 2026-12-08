@extends('layouts.app')

@section('title', 'Report a Lab Incident - Labs')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Report a Lab Incident',
        'subtitle' => 'Log safety incidents, injuries, chemical spills, or damaged apparatus for administrative review.',
        'hideSetupBtn' => true
    ])

    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-rose-50/60 border-b border-rose-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-flag"></i>
                </span>
                <h2 class="text-sm font-black text-slate-900">Safety Incident Report Form</h2>
            </div>
            <a href="{{ route('labs.incidents') }}"
               class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Incidents
            </a>
        </div>

        <form action="{{ route('labs.incidents.store') }}" method="POST" class="p-6 space-y-5 text-xs">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Laboratory <span class="text-rose-500">*</span></label>
                    <select name="lab_profile_id" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <option value="">Pick the lab…</option>
                        @foreach($labs as $l)
                            <option value="{{ $l->id }}">{{ $l->name }} · {{ $l->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Date &amp; Time Occurred <span class="text-rose-500">*</span></label>
                    <input type="datetime-local" name="occurred_at" value="{{ date('Y-m-d\TH:i') }}" required
                           class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Severity Level <span class="text-rose-500">*</span></label>
                    <select name="severity" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="minor" selected>Minor (handled in lab / first aid)</option>
                        <option value="moderate">Moderate (equipment damage / medical room visit)</option>
                        <option value="serious">Serious (hospital visit / major damage / evacuation)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Incident Kind <span class="text-rose-500">*</span></label>
                    <select name="type" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50">
                        <option value="injury">Injury / cut / burn</option>
                        <option value="spill">Chemical spill</option>
                        <option value="fire">Fire / smoke</option>
                        <option value="gas">Gas leak / fumes</option>
                        <option value="electrical">Electrical shock / short</option>
                        <option value="breakage">Breakage</option>
                        <option value="near_miss">Near miss</option>
                        <option value="other" selected>Other</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Incident Summary Title <span class="text-rose-500">*</span></label>
                <input type="text" name="title" required placeholder="e.g. Sparking from power strip at bench 2"
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">What Happened</label>
                <textarea name="description" rows="3" placeholder="Provide factual details of the incident sequence..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">People Involved / Witnesses</label>
                <textarea name="people_involved" rows="2" placeholder="Names of students, supervising teacher, lab assistant..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">First Aid / Immediate Action Already Taken</label>
                <textarea name="action_taken" rows="2" placeholder="First aid administered, mains switched off, area evacuated..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('labs.incidents') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #e11d48 0%, #be123c 100%); box-shadow: 0 4px 12px -2px rgba(225, 29, 72, 0.35);">
                    <i class="fa-solid fa-check mr-1.5"></i> Log Incident
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
