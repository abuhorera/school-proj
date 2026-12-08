@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Score Moderation Console - OSM')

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

    <x-glass-banner
        theme="indigo"
        eyebrow="Head Examiner Moderation"
        title="Score Moderation Console"
        subtitle="Inspect evaluated answer scripts, audit borderline or sampled booklets, override scores with rationale, and finalize marks."
        icon="fa-solid fa-scale-balanced"
    >
        <x-slot:actions>
            <a href="{{ route('osm.evaluate') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white hover:bg-indigo-50 text-indigo-700 font-bold text-xs border border-indigo-200/90 shadow-2xs transition whitespace-nowrap">
                <i class="fa-solid fa-pen-nib text-[11px]"></i>
                <span>Evaluate Queue</span>
            </a>
            <a href="{{ route('osm.sessions.create') }}"
               class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full font-bold text-xs hover:brightness-110 transition whitespace-nowrap"
               style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); color: #ffffff; box-shadow: 0 6px 16px -4px rgba(79, 70, 229, 0.45);">
                <i class="fa-solid fa-plus text-[11px]"></i>
                <span>New Session</span>
            </a>
        </x-slot:actions>
    </x-glass-banner>

    <!-- Session Selector Card -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5">
        <form method="GET" action="{{ route('osm.moderation') }}" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end text-xs">
            <div class="md:col-span-9 space-y-1">
                <label class="block text-[11px] font-bold text-slate-500 uppercase tracking-wider">Session (moderation enabled)</label>
                <select name="session_id" onchange="this.form.submit()"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none transition font-medium">
                    <option value="">-- Select a session --</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" {{ $selectedSession && $selectedSession->id == $s->id ? 'selected' : '' }}>
                            {{ $s->title }} ({{ $s->subject?->name ?? 'Subject' }}) &mdash; {{ $s->papers()->where('status', 'Pending')->count() }} pending
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="md:col-span-3">
                <button type="submit"
                        class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Load Papers</span>
                </button>
            </div>
        </form>
    </div>

    @if($selectedSession)
        <!-- Moderation KPI Metrics -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Papers</div>
                <div class="text-2xl font-black text-slate-800 mt-1">{{ $papers->count() }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Evaluated</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $papers->whereIn('status', ['Evaluated', 'Moderated'])->count() }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">Moderated &amp; Approved</div>
                <div class="text-2xl font-black text-indigo-600 mt-1">{{ $papers->where('is_moderated', true)->count() }}</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs text-center">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Moderation Policy</div>
                <div class="text-sm font-black text-slate-700 mt-2">{{ strtoupper(str_replace('_', ' ', $selectedSession->moderation_level)) }}</div>
            </div>
        </div>

        <!-- Moderation Queue Table -->
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
            <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-scale-balanced text-indigo-600 text-sm"></i>
                    <h3 class="text-sm font-black text-slate-800">Moderation Queue: {{ $selectedSession->title }}</h3>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-white border border-slate-200 text-slate-700 font-bold text-[11px]">Max {{ (int)$selectedSession->total_marks }} marks</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                        <tr>
                            <th class="py-3 px-4">Student</th>
                            <th class="py-3 px-4">Evaluator</th>
                            <th class="py-3 px-4">Score</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($papers as $paper)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-slate-900">
                                        {{ $selectedSession->anonymous_mode ? $paper->anonymous_code : ($paper->student?->first_name . ' ' . $paper->student?->last_name) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ $paper->original_file_name ?? 'paper.pdf' }}</div>
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($paper->evaluator)
                                        <span class="font-bold text-slate-700 inline-flex items-center space-x-1">
                                            <i class="fa-solid fa-user-check text-slate-400"></i>
                                            <span>{{ $paper->evaluator->first_name }} {{ $paper->evaluator->last_name }}</span>
                                        </span>
                                    @else
                                        <span class="text-slate-400 italic">Not assigned</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-black {{ $paper->status == 'Evaluated' || $paper->status == 'Moderated' ? 'text-emerald-600' : 'text-slate-400' }}">
                                        {{ $paper->total_score }} / {{ (int)$selectedSession->total_marks }}
                                    </div>
                                    @if($paper->is_moderated)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded bg-sky-50 text-sky-700 font-bold text-[10px] border border-sky-100">
                                            Moderated: {{ $paper->moderated_score }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($paper->status == 'Moderated')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 text-sky-700"><i class="fa-solid fa-scale-balanced mr-1"></i> Moderated</span>
                                    @elseif($paper->status == 'Evaluated')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i> Evaluated</span>
                                    @elseif($paper->status == 'Rejected')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700"><i class="fa-solid fa-ban mr-1"></i> Rejected</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600"><i class="fa-solid fa-hourglass-half mr-1"></i> Pending</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('osm.evaluate.canvas', $paper->id) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition inline-flex items-center space-x-1">
                                            <i class="fa-solid fa-eye text-[10px]"></i>
                                            <span>View Script</span>
                                        </a>
                                        <button type="button" onclick="openOsmModal('moderateModal{{ $paper->id }}')"
                                                class="px-2.5 py-1.5 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold text-[11px] border border-indigo-200 transition inline-flex items-center space-x-1 cursor-pointer">
                                            <i class="fa-solid fa-scale-balanced text-[10px]"></i>
                                            <span>Moderate</span>
                                        </button>
                                    </div>

                                    <!-- Tailwind Moderation Modal -->
                                    <div id="moderateModal{{ $paper->id }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4 text-left" onclick="if(event.target===this) closeOsmModal('moderateModal{{ $paper->id }}')">
                                        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
                                            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                                                <h4 class="text-sm font-black flex items-center space-x-2">
                                                    <i class="fa-solid fa-scale-balanced text-indigo-400"></i>
                                                    <span>Head Examiner Moderation</span>
                                                </h4>
                                                <button type="button" onclick="closeOsmModal('moderateModal{{ $paper->id }}')" class="text-slate-400 hover:text-white cursor-pointer">
                                                    <i class="fa-solid fa-xmark text-base"></i>
                                                </button>
                                            </div>

                                            <form action="{{ route('osm.moderation.save', $paper->id) }}" method="POST" class="p-5 space-y-4 text-xs">
                                                @csrf
                                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-slate-600 space-y-1">
                                                    <div>Paper: <strong class="text-slate-900">{{ $paper->anonymous_code }}</strong> &middot; Evaluator: <strong class="text-slate-900">{{ $paper->evaluator?->first_name ?? 'Faculty' }}</strong></div>
                                                    <div>Original Evaluator Score: <strong class="text-indigo-700">{{ $paper->total_score }} / {{ (int)$selectedSession->total_marks }}</strong></div>
                                                </div>

                                                <div class="space-y-1.5">
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Final Moderated Score (Max {{ (int)$selectedSession->total_marks }}) *</label>
                                                    <input type="number" step="0.5" name="moderated_score" required
                                                           value="{{ $paper->is_moderated ? $paper->moderated_score : $paper->total_score }}"
                                                           max="{{ $selectedSession->total_marks }}"
                                                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none font-bold text-slate-900">
                                                </div>

                                                <div class="space-y-1.5">
                                                    <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Moderator Rationale / Remarks</label>
                                                    <textarea name="moderator_notes" rows="3" placeholder="Reason for mark revision or endorsement notes..."
                                                              class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 outline-none">{{ $paper->moderator_notes }}</textarea>
                                                </div>

                                                <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                                                    <button type="button" onclick="closeOsmModal('moderateModal{{ $paper->id }}')" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                                                        Cancel
                                                    </button>
                                                    <button type="submit"
                                                            class="px-4 py-2 rounded-xl font-bold text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                                                            style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);">
                                                        <i class="fa-solid fa-circle-check text-[11px]"></i>
                                                        <span>Save Moderation</span>
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-400">
                                    No papers found in this session.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs py-14 text-center text-slate-400">
            <i class="fa-solid fa-scale-balanced text-4xl mb-3 block text-slate-300"></i>
            <h5 class="text-sm font-bold text-slate-600">Select a session above to moderate its evaluated papers.</h5>
        </div>
    @endif
</div>

<script>
    function openOsmModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeOsmModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }
</script>
@endsection
