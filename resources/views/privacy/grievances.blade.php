@extends('layouts.app')

@section('title', 'Privacy Grievance Redressal & DPO Desk')

@section('content')
<div class="space-y-6 max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-slate-800">Privacy Grievance & DPO Desk</h1>
            <p class="text-xs text-slate-500">
                Statutory Data Principal Grievance Redressal under <strong>DPDP Act 2023 (Section 13)</strong> & <strong>GDPR (Article 38)</strong>. 30-day statutory resolution timeline.
            </p>
        </div>
        <div class="flex items-center space-x-2">
            <button type="button" onclick="document.getElementById('new-grievance-modal').classList.remove('hidden')" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition shadow-xs flex items-center space-x-1.5">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>File Privacy Inquiry / SAR</span>
            </button>
            <a href="{{ route('compliance.privacy.notice') }}" class="bg-white border border-slate-200 text-slate-700 font-bold px-4 py-2.5 rounded-xl text-xs hover:bg-slate-50 transition shadow-xs">
                Privacy Notice
            </a>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-lg font-bold">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-semibold">Total Privacy Tickets</p>
                <p class="text-2xl font-black text-slate-800">{{ $grievances->total() }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg font-bold">
                <i class="fa-solid fa-hourglass-half"></i>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-semibold">Pending Review</p>
                <p class="text-2xl font-black text-slate-800">{{ $pendingCount }}</p>
            </div>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs flex items-center space-x-4">
            <div class="w-12 h-12 rounded-xl {{ $overdueCount > 0 ? 'bg-rose-50 text-rose-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center text-lg font-bold">
                <i class="fa-solid {{ $overdueCount > 0 ? 'fa-triangle-exclamation' : 'fa-check' }}"></i>
            </div>
            <div>
                <p class="text-xs text-slate-400 font-semibold">Overdue Statutory SLA (>30d)</p>
                <p class="text-2xl font-black {{ $overdueCount > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $overdueCount }}</p>
            </div>
        </div>
    </div>

    <!-- Grievance Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-sm text-slate-800">Grievance & Subject Access Request Log</h2>
            <div class="flex items-center space-x-2">
                <a href="{{ route('compliance.privacy.grievances') }}" class="text-xs font-semibold px-2.5 py-1 rounded-lg {{ !request('status') ? 'bg-slate-800 text-white' : 'text-slate-500 hover:bg-slate-100' }}">All</a>
                <a href="{{ route('compliance.privacy.grievances', ['status' => 'pending']) }}" class="text-xs font-semibold px-2.5 py-1 rounded-lg {{ request('status') === 'pending' ? 'bg-amber-600 text-white' : 'text-slate-500 hover:bg-slate-100' }}">Pending</a>
                <a href="{{ route('compliance.privacy.grievances', ['status' => 'resolved']) }}" class="text-xs font-semibold px-2.5 py-1 rounded-lg {{ request('status') === 'resolved' ? 'bg-emerald-600 text-white' : 'text-slate-500 hover:bg-slate-100' }}">Resolved</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 uppercase font-bold border-b border-slate-200/60">
                    <tr>
                        <th class="px-4 py-3">Ticket #</th>
                        <th class="px-4 py-3">Requester & Type</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Student Associated</th>
                        <th class="px-4 py-3">Statutory SLA</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($grievances as $g)
                    <tr class="hover:bg-slate-50/50">
                        <td class="px-4 py-3 font-mono font-bold text-blue-600">{{ $g->ticket_no }}</td>
                        <td class="px-4 py-3">
                            <span class="font-bold text-slate-800">{{ $g->requester_name }}</span>
                            <span class="text-[10px] text-slate-400 block uppercase">({{ $g->requester_type }})</span>
                        </td>
                        <td class="px-4 py-3 font-medium text-slate-700">
                            {{ \App\Models\PrivacyGrievance::TYPES[$g->request_type] ?? $g->request_type }}
                        </td>
                        <td class="px-4 py-3">
                            @if($g->student)
                            <a href="{{ route('students.show', $g->student->id) }}" class="text-blue-600 hover:underline font-bold">
                                {{ $g->student->full_name }}
                            </a>
                            @else
                            <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($g->isResolved())
                            <span class="text-emerald-700 font-medium">Resolved</span>
                            @elseif($g->isOverdue())
                            <span class="text-rose-600 font-bold bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200">
                                Breached
                            </span>
                            @else
                            <span class="text-slate-600 font-medium">{{ $g->daysRemaining() }} days left</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($g->status === 'resolved')
                            <span class="bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                                Resolved
                            </span>
                            @elseif($g->status === 'pending')
                            <span class="bg-amber-50 text-amber-700 border border-amber-200 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                                Pending
                            </span>
                            @else
                            <span class="bg-slate-100 text-slate-700 border border-slate-200 font-bold px-2.5 py-0.5 rounded-full text-[10px]">
                                {{ ucfirst($g->status) }}
                            </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button type="button" onclick="openResolveModal('{{ $g->id }}', '{{ $g->ticket_no }}', '{{ addslashes($g->details) }}', '{{ addslashes($g->dpo_response ?? '') }}', '{{ $g->status }}')" class="bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold px-3 py-1.5 rounded-xl text-xs shadow-xs transition">
                                Review / Resolve
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-400 text-xs">
                            No privacy grievances or Subject Access Requests recorded.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="p-4 border-t border-slate-100">
            {{ $grievances->links() }}
        </div>
    </div>
</div>

<!-- Modal: File Grievance -->
<div id="new-grievance-modal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-base text-slate-800">File Privacy Inquiry / Request</h3>
            <button type="button" onclick="document.getElementById('new-grievance-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <form action="{{ route('compliance.privacy.grievances.submit') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Requester Full Name *</label>
                <input type="text" name="requester_name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="requester_email" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="requester_phone" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Request Category *</label>
                <select name="request_type" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    @foreach(\App\Models\PrivacyGrievance::TYPES as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">Inquiry / Grievance Details *</label>
                <textarea name="details" rows="4" required placeholder="Describe the request or concern..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
            </div>
            <div class="pt-2 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('new-grievance-modal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold">
                    Cancel
                </button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl font-bold shadow-xs">
                    Submit Ticket
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Resolve Grievance -->
<div id="resolve-modal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h3 class="font-bold text-base text-slate-800">DPO Review: <span id="modal-ticket-no" class="font-mono text-blue-600"></span></h3>
            <button type="button" onclick="document.getElementById('resolve-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-xs">
            <p class="font-bold text-slate-700 mb-1">Inquiry Details:</p>
            <p id="modal-details" class="text-slate-600 leading-relaxed"></p>
        </div>
        <form id="resolve-form" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1">Resolution Status *</label>
                <select name="status" id="modal-status" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2">
                    <option value="resolved">Resolved</option>
                    <option value="in_review">In Review</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-700 mb-1">DPO Findings & Response Note *</label>
                <textarea name="dpo_response" id="modal-response" rows="4" required placeholder="Enter formal resolution or action taken..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"></textarea>
            </div>
            <div class="pt-2 flex justify-end space-x-2">
                <button type="button" onclick="document.getElementById('resolve-modal').classList.add('hidden')" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl font-bold">
                    Close
                </button>
                <button type="submit" class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold shadow-xs">
                    Save Resolution
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openResolveModal(id, ticketNo, details, response, status) {
    document.getElementById('modal-ticket-no').innerText = ticketNo;
    document.getElementById('modal-details').innerText = details;
    document.getElementById('modal-response').value = response;
    document.getElementById('modal-status').value = status;
    document.getElementById('resolve-form').action = '/school/compliance/privacy/grievances/' + id + '/resolve';
    document.getElementById('resolve-modal').classList.remove('hidden');
}
</script>
@endsection
