@extends('layouts.app')

@section('title', $incident->incident_no . ' - Lab Incident Dossier')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => $incident->incident_no . ' · ' . Str::limit($incident->title, 45),
        'subtitle' => 'Incident dossier, safety findings, and resolution audit trail.',
        'hideSetupBtn' => true
    ])

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Cols: Dossier -->
        <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-file-medical text-indigo-600 text-sm"></i>
                    <h2 class="text-sm font-black text-slate-800">Incident Dossier: {{ $incident->incident_no }}</h2>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-black uppercase border {{ $incident->status === 'open' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                    {{ ucfirst($incident->status) }}
                </span>
            </div>

            <div class="p-6 space-y-5 text-xs">
                <div class="flex flex-wrap items-start justify-between gap-4 pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-black text-slate-900 mb-2">{{ $incident->title }}</h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $incident->severity === 'serious' ? 'bg-rose-100 text-rose-800' : ($incident->severity === 'moderate' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700') }}">
                                {{ ucfirst($incident->severity) }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">
                                {{ $incident->type_label }}
                            </span>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-black text-slate-900 text-sm">{{ $incident->occurred_at->format('d M Y') }}</div>
                        <div class="text-[11px] text-slate-400">{{ $incident->occurred_at->format('h:i A') }}</div>
                    </div>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">Laboratory</div>
                    @if($incident->lab)
                        <a href="{{ route('labs.show', $incident->lab->id) }}" class="font-bold text-indigo-600 hover:underline text-sm">
                            {{ $incident->lab->name }}
                        </a>
                        <span class="text-slate-400 ml-1">({{ $incident->lab->code }} · {{ $incident->lab->floor }})</span>
                    @else
                        <span class="text-slate-400">Not specified</span>
                    @endif
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Detailed Description</div>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed">
                        {{ $incident->description ?: 'No detailed narrative provided.' }}
                    </div>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">People Involved / Witnesses</div>
                    <div class="text-slate-800 font-medium">{{ $incident->people_involved ?: 'None listed.' }}</div>
                </div>

                <div>
                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1">First Aid / Immediate Action Taken</div>
                    <div class="text-slate-800 font-medium">{{ $incident->action_taken ?: 'None listed.' }}</div>
                </div>
            </div>
        </div>

        <!-- Right 4 Cols: Resolution & Action -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2">
                <i class="fa-solid fa-list-check text-emerald-600 text-sm"></i>
                <h2 class="text-sm font-black text-slate-800">Status &amp; Resolution</h2>
            </div>

            <div class="p-5 space-y-4 text-xs">
                @if($incident->status === 'open')
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 flex items-start gap-2.5">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5"></i>
                        <span>This incident is currently <strong>OPEN</strong> and requires resolution review.</span>
                    </div>

                    <form action="{{ route('labs.incidents.close', $incident->id) }}" method="POST" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block font-bold text-slate-700 mb-1.5">Closing / Resolution Notes <span class="text-rose-500">*</span></label>
                            <textarea name="closing_note" rows="4" required placeholder="Detail corrective action, repairs, replacements, or safety briefing conducted..."
                                      class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none"></textarea>
                        </div>
                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                                style="background: linear-gradient(135deg, #059669 0%, #10b981 100%);">
                            <i class="fa-solid fa-check-double mr-1.5"></i> Mark as Closed
                        </button>
                    </form>
                @else
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5"></i>
                        <span>Closed on <strong>{{ $incident->closed_at ? $incident->closed_at->format('d M Y, H:i') : 'recorded date' }}</strong>.</span>
                    </div>

                    @if($incident->closing_note)
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-1.5">Resolution Notes</div>
                            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed">
                                {{ $incident->closing_note }}
                            </div>
                        </div>
                    @endif
                @endif

                <div class="pt-3 border-t border-slate-100">
                    <a href="{{ route('labs.incidents') }}"
                       class="w-full py-2 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold transition flex items-center justify-center gap-1.5">
                        <i class="fa-solid fa-arrow-left"></i> Back to Incident Log
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
