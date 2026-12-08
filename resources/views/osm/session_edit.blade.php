@extends('layouts.app')

@section('title', 'Edit Session - ' . $session->title)

@section('content')
<div class="space-y-6">
    @include('osm.partials.subnav')

    <x-glass-banner
        theme="blue"
        eyebrow="Edit Session"
        title="Edit Evaluation Session"
        subtitle="Update parameters, status, deadline, and evaluation integrity policies for {{ $session->title }}."
        icon="fa-solid fa-pen-to-square"
    >
        <x-slot:actions>
            <a href="{{ route('osm.sessions.show', $session->id) }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-blue-50 text-blue-700 font-bold text-xs border border-blue-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-arrow-left text-[11px]"></i>
                <span>Back to Session</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2.5">
            <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-xs">
                <i class="fa-solid fa-sliders"></i>
            </div>
            <div>
                <h2 class="text-sm font-black text-slate-800">{{ $session->title }}</h2>
                <p class="text-[11px] text-slate-500">Modify session metadata, status, and scoring controls</p>
            </div>
        </div>

        <form action="{{ route('osm.sessions.update', $session->id) }}" method="POST" class="p-6 space-y-6 text-xs">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                <div class="md:col-span-6 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Title <span class="text-rose-500">*</span></label>
                    <input type="text" name="title" value="{{ old('title', $session->title) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition font-medium text-slate-800">
                </div>

                <div class="md:col-span-3 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Total Max Marks <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.5" name="total_marks" value="{{ old('total_marks', $session->total_marks) }}" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition font-bold text-slate-800">
                </div>

                <div class="md:col-span-3 space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Status</label>
                    <select name="status"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        <option value="Draft" {{ $session->status == 'Draft' ? 'selected' : '' }}>Draft</option>
                        <option value="Uploading" {{ $session->status == 'Uploading' ? 'selected' : '' }}>Uploading</option>
                        <option value="Ready" {{ $session->status == 'Ready' ? 'selected' : '' }}>Ready</option>
                        <option value="Evaluating" {{ $session->status == 'Evaluating' ? 'selected' : '' }}>Evaluating</option>
                        <option value="Moderation" {{ $session->status == 'Moderation' ? 'selected' : '' }}>Moderation</option>
                        <option value="Completed" {{ $session->status == 'Completed' ? 'selected' : '' }}>Completed</option>
                        <option value="Archived" {{ $session->status == 'Archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Class</label>
                    <select name="school_class_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        <option value="">-- Select Class --</option>
                        @foreach($classes as $c)
                            <option value="{{ $c->id }}" {{ $session->school_class_id == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Section</label>
                    <select name="section_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        <option value="">-- All sections --</option>
                        @foreach($sections as $sec)
                            <option value="{{ $sec->id }}" {{ $session->section_id == $sec->id ? 'selected' : '' }}>{{ $sec->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Subject</label>
                    <select name="subject_id"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        <option value="">-- Select Subject --</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" {{ $session->subject_id == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Evaluation Deadline</label>
                    <input type="date" name="evaluation_deadline" value="{{ old('evaluation_deadline', optional($session->evaluation_deadline)->format('Y-m-d')) }}"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Moderation Level</label>
                    <select name="moderation_level"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">
                        <option value="sample_10" {{ $session->moderation_level == 'sample_10' ? 'selected' : '' }}>10% Random Sample</option>
                        <option value="sample_20" {{ $session->moderation_level == 'sample_20' ? 'selected' : '' }}>20% Random Sample</option>
                        <option value="borderline" {{ $session->moderation_level == 'borderline' ? 'selected' : '' }}>Borderline Cases (&plusmn;3% of pass/distinction)</option>
                        <option value="full" {{ $session->moderation_level == 'full' ? 'selected' : '' }}>100% Full Moderation</option>
                        <option value="none" {{ $session->moderation_level == 'none' ? 'selected' : '' }}>No Moderation</option>
                    </select>
                </div>
            </div>

            <!-- Switches -->
            <div class="pt-5 border-t border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-4">
                <label for="sync_to_report_card" class="flex items-start gap-3 p-4 rounded-xl bg-slate-50/70 hover:bg-blue-50/40 border border-slate-200/80 cursor-pointer transition">
                    <input type="checkbox" id="sync_to_report_card" name="sync_to_report_card" value="1" {{ $session->sync_to_report_card ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                    <div>
                        <div class="font-bold text-slate-800">Report Card Sync</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Allow sync to exam marks</div>
                    </div>
                </label>

                <label for="publish_to_parent" class="flex items-start gap-3 p-4 rounded-xl bg-slate-50/70 hover:bg-blue-50/40 border border-slate-200/80 cursor-pointer transition">
                    <input type="checkbox" id="publish_to_parent" name="publish_to_parent" value="1" {{ $session->publish_to_parent ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                    <div>
                        <div class="font-bold text-slate-800">Parent Portal</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Show evaluated copy to parents</div>
                    </div>
                </label>

                <label for="anonymous_mode" class="flex items-start gap-3 p-4 rounded-xl bg-slate-50/70 hover:bg-blue-50/40 border border-slate-200/80 cursor-pointer transition">
                    <input type="checkbox" id="anonymous_mode" name="anonymous_mode" value="1" {{ $session->anonymous_mode ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded text-blue-600 focus:ring-blue-500 border-slate-300">
                    <div>
                        <div class="font-bold text-slate-800">Anonymous Evaluation</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">Blind marking (hide identity)</div>
                    </div>
                </label>
            </div>

            <div class="pt-5 border-t border-slate-100 flex items-center justify-end space-x-2.5">
                <a href="{{ route('osm.sessions.show', $session->id) }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold transition">
                    Cancel
                </a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.4);">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Update Session</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
