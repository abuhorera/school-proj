@extends('layouts.app')

@section('title', 'PTM, Surveys, Documents & Helpdesk — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'PTM, Surveys, Documents & Helpdesk',
        'subtitle' => 'Parent-Teacher Meetings, feedback surveys, school documents, behavior/HPC, gallery & support.',
        'routeName' => 'portal.engagement',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Helpdesk / Complaints -->
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4 text-xs">
                <h2 class="font-bold text-slate-900 text-sm">Student / Parent Helpdesk</h2>
                <form method="POST" action="{{ route('portal.complaints.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Category</label>
                        <select name="complaint_type" class="w-full px-3 py-2 rounded-xl border border-slate-300">
                            @foreach(['Academic', 'Transport', 'Infrastructure', 'Fees', 'Canteen', 'Other'] as $type)
                                <option value="{{ $type }}">{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Message / Issue</label>
                        <textarea name="description" rows="3" required placeholder="Describe your query or concern..." class="w-full px-3 py-2 rounded-xl border border-slate-300"></textarea>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white font-bold rounded-xl transition">
                        Submit Ticket
                    </button>
                </form>

                <div class="border-t border-slate-100 pt-3 space-y-2">
                    <div class="font-bold text-slate-700 text-[11px] uppercase">Recent Tickets</div>
                    @forelse($complaints as $c)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 space-y-1">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $c->complaint_type }}</span>
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">{{ $c->status }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600">{{ $c->description }}</p>
                            @if($c->action_taken)
                                <div class="text-[10px] text-emerald-700">Resolution: {{ $c->action_taken }}</div>
                            @endif
                        </div>
                    @empty
                        <p class="text-slate-400">No support tickets submitted yet.</p>
                    @endforelse
                </div>
            </div>

            <!-- PTM Schedule & Documents -->
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100">
                        <h2 class="font-bold text-slate-900 text-sm">Parent-Teacher Meetings (PTM)</h2>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($ptmMeetings as $ptm)
                            @php $rsvp = $ptmAttendances[$ptm->id] ?? null; @endphp
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-900">{{ $ptm->title }}</span>
                                    <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[10px]">{{ $ptm->mode }}</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $ptm->meeting_date ? \Carbon\Carbon::parse($ptm->meeting_date)->format('d M Y') : '' }} • {{ $ptm->start_time }} – {{ $ptm->end_time }}
                                </div>
                                @if($ptm->agenda)
                                    <p class="text-[11px] text-slate-600">{{ $ptm->agenda }}</p>
                                @endif
                                @if($rsvp)
                                    <div class="text-[11px] text-emerald-700 font-semibold">
                                        RSVP: {{ $rsvp->attendance_status }} @if($rsvp->slot_time) ({{ $rsvp->slot_time }}) @endif
                                    </div>
                                @endif
                                @if($user->isParent())
                                    <form method="POST" action="{{ route('portal.parent.ptm.rsvp', $ptm->id) }}" class="flex flex-wrap items-center gap-2 pt-1">
                                        @csrf
                                        <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                                        <select name="attendance_status" class="px-2.5 py-1 rounded-lg border border-slate-300 text-[11px]">
                                            @foreach(['Confirmed', 'Reschedule Requested', 'Unable to Attend'] as $st)
                                                <option value="{{ $st }}" {{ ($rsvp?->attendance_status ?? '') === $st ? 'selected' : '' }}>{{ $st }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="slot_time" value="{{ $rsvp?->slot_time }}" placeholder="Preferred slot (e.g. 10:30 AM)" class="px-2.5 py-1 rounded-lg border border-slate-300 text-[11px] w-44">
                                        <button type="submit" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-[11px]">Save RSVP</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs">No PTM meetings scheduled.</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100">
                        <h2 class="font-bold text-slate-900 text-sm">My Uploaded School Documents</h2>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($documents as $doc)
                            <div class="p-3.5 flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ $doc->name }}</span>
                                <a href="{{ route('portal.documents.download', $doc->id) }}" class="px-3 py-1 bg-slate-800 text-white font-bold rounded-lg text-[11px]">Download</a>
                            </div>
                        @empty
                            <div class="p-6 text-center text-slate-400 text-xs">No documents on file.</div>
                        @endforelse
                    </div>
                </div>

                <!-- Issued School Certificates & Online Request -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="p-4 border-b border-slate-100">
                        <h2 class="font-bold text-slate-900 text-sm">Issued Certificates &amp; Requests</h2>
                    </div>
                    <div class="divide-y divide-slate-100 text-xs">
                        @forelse($issuedCertificates as $ic)
                            <div class="p-3.5 flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $ic->certificate_type }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $ic->certificate_no }} • {{ $ic->issue_date?->format('d M Y') }}</div>
                                </div>
                                <a href="{{ route('portal.certificates.print', $ic->id) }}" target="_blank" class="px-3 py-1 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-lg text-[11px]">View / Print</a>
                            </div>
                        @empty
                            <div class="p-4 text-center text-slate-400 text-xs">No official certificates issued yet.</div>
                        @endforelse
                    </div>
                    <div class="p-4 bg-slate-50/70 border-t border-slate-100 space-y-3 text-xs">
                        <div class="font-bold text-slate-800">Request a Certificate from School Office</div>
                        <form method="POST" action="{{ route('portal.certificate-requests.store') }}" class="space-y-2.5">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <select name="certificate_type" required class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs">
                                <option value="Bonafide Certificate">Bonafide Certificate</option>
                                <option value="Character Certificate">Character Certificate</option>
                                <option value="Study Certificate">Study Certificate</option>
                                <option value="Transfer Certificate (TC)">Transfer Certificate (TC)</option>
                            </select>
                            <textarea name="purpose" rows="2" required placeholder="Reason / purpose for certificate request..." class="w-full px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs"></textarea>
                            <button type="submit" class="px-4 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-lg text-[11px]">Submit Request</button>
                        </form>

                        @if($certificateRequests->isNotEmpty())
                            <div class="pt-2 border-t border-slate-200 space-y-1.5">
                                <div class="font-bold text-slate-700 text-[11px]">Recent Requests</div>
                                @foreach($certificateRequests as $cr)
                                    <div class="flex items-center justify-between text-[11px] bg-white px-2.5 py-1.5 rounded-lg border border-slate-200">
                                        <span>{{ $cr->certificate_type }}</span>
                                        <span class="font-bold uppercase {{ $cr->status === 'issued' ? 'text-emerald-700' : ($cr->status === 'rejected' ? 'text-rose-700' : 'text-amber-700') }}">{{ $cr->status }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Active Surveys -->
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-900 text-sm">School Surveys &amp; Feedback Polls</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($surveys as $srv)
                    <div class="p-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <div class="font-black text-slate-900 text-sm">{{ $srv->title }}</div>
                                @if($srv->description)
                                    <div class="text-[11px] text-slate-500">{{ $srv->description }}</div>
                                @endif
                            </div>
                            @if(in_array($srv->id, $answeredSurveyIds, true) && !$srv->allow_resubmit)
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">Submitted</span>
                            @endif
                        </div>

                        @if(!in_array($srv->id, $answeredSurveyIds, true) || $srv->allow_resubmit)
                            <form method="POST" action="{{ route('portal.surveys.submit', $srv->id) }}" class="space-y-3 bg-slate-50 p-4 rounded-xl">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                                @foreach($srv->questions as $q)
                                    <div>
                                        <label class="block font-bold text-slate-700 mb-1">{{ $q->question_text }}</label>
                                        @if(in_array($q->question_type, ['rating_scale', 'nps_score']))
                                            <input type="number" name="answers[{{ $q->id }}]" min="{{ $q->scale_min ?? 1 }}" max="{{ $q->scale_max ?? 5 }}" {{ $q->is_required ? 'required' : '' }} class="px-3 py-1.5 rounded-lg border border-slate-300 w-28">
                                        @elseif($q->question_type === 'yes_no')
                                            <select name="answers[{{ $q->id }}]" {{ $q->is_required ? 'required' : '' }} class="px-3 py-1.5 rounded-lg border border-slate-300">
                                                <option value="Yes">Yes</option>
                                                <option value="No">No</option>
                                            </select>
                                        @else
                                            <input type="text" name="answers[{{ $q->id }}]" {{ $q->is_required ? 'required' : '' }} class="w-full px-3 py-1.5 rounded-lg border border-slate-300">
                                        @endif
                                    </div>
                                @endforeach
                                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl">Submit Feedback</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No active surveys right now.</div>
                @endforelse
            </div>
        </div>

        <!-- Behavior, HPC & Lab/Inventory + Gallery -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3 text-xs">
                <h2 class="font-bold text-slate-900 text-sm">Behavior Remarks &amp; Holistic Progress (HPC)</h2>
                @forelse($behaviors as $b)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="font-bold text-slate-800">{{ $b->title ?? $b->category ?? 'Remark' }}</div>
                        <div class="text-[11px] text-slate-600">{{ $b->description ?? $b->remarks ?? '' }}</div>
                    </div>
                @empty
                    <p class="text-slate-400">No behavior remarks recorded.</p>
                @endforelse

                @if($hpcCards->isNotEmpty())
                    <div class="pt-2 border-t border-slate-100 space-y-2">
                        <div class="font-bold text-slate-700">Published HPC Cards: {{ $hpcCards->count() }}</div>
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-3 text-xs">
                <h2 class="font-bold text-slate-900 text-sm">School Photo Gallery</h2>
                @forelse($albums as $album)
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                        <div class="font-bold text-slate-900">{{ $album->title }}</div>
                        @if($album->description)
                            <div class="text-[11px] text-slate-500">{{ $album->description }}</div>
                        @endif
                        <div class="text-[10px] text-indigo-600 font-semibold mt-1">{{ $album->photos->count() }} photo(s)</div>
                    </div>
                @empty
                    <p class="text-slate-400">No published photo albums yet.</p>
                @endforelse
            </div>
        </div>
    @endif
</div>
@endsection
