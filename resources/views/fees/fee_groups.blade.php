@extends('layouts.app')
@section('flash_success_handled', '1')
@section('flash_handled', '1')

@section('title', 'Fee Groups Master')

@push('styles')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
    .tpl-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    .badge-pill-fee {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>
@endpush

@section('content')
@php
    $classOptions = $classes->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values();
    $sessionName = fn ($id) => optional($sessions->firstWhere('id', $id))->name ?? '—';
@endphp
<div class="w-full space-y-6">

    {{-- Flash Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center justify-content-between p-3 rounded-xl border-0 shadow-sm" role="alert" style="background: #ecfdf5; border-left: 5px solid #10b981 !important; color: #065f46;">
            <div class="d-flex align-items-center">
                <i class="fas fa-check-circle mr-2 text-success" style="font-size: 1.1rem;"></i>
                <strong>{{ session('success') }}</strong>
            </div>
            <button type="button" class="close p-3" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-start justify-content-between p-3 rounded-xl border-0 shadow-sm" role="alert" style="background: #fef2f2; border-left: 5px solid #ef4444 !important; color: #991b1b;">
            <div class="d-flex align-items-start">
                <i class="fas fa-exclamation-triangle mr-2 mt-1 text-danger" style="font-size: 1.1rem;"></i>
                <div>
                    @if(session('error'))<strong>{{ session('error') }}</strong>@endif
                    @foreach($errors->all() as $err)<div class="font-semibold">{{ $err }}</div>@endforeach
                </div>
            </div>
            <button type="button" class="close p-3" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        </div>
    @endif

    @if($extraCurrent->isNotEmpty())
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900" role="note">
            <i class="fa-solid fa-triangle-exclamation mt-0.5 text-amber-600"></i>
            <div>
                <span class="font-semibold">{{ $extraCurrent->count() }} sessions are marked as current:</span>
                {{ $extraCurrent->pluck('name')->implode(', ') }}. Fees use <strong>{{ $sessionName($currentSessionId) }}</strong>.
                Set the right one in <a class="underline font-semibold" href="{{ route('academics.sessions') }}">Academics → Sessions</a>.
            </div>
        </div>
    @endif

    <!-- Header & Action Bar -->
    <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="min-w-0 flex-1 flex items-center space-x-3" style="min-width: 260px;">
            <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;">
                <i class="fa-solid fa-layer-group" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-emerald-700 uppercase tracking-wider">Fee Structure</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Fee Groups</h1>
                <p class="text-xs text-slate-600 mt-0.5">A group holds fee heads with a price and due date — one price for all classes, or a different price per class. Assign a group to give its fees to students.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <form method="GET" action="{{ route('fees.groups') }}" class="flex items-center gap-1.5">
                <label for="sessionFilter" class="text-[11px] font-bold text-slate-600">Session</label>
                <select id="sessionFilter" name="session_id" onchange="this.form.submit()" class="text-xs border border-slate-300 rounded-lg px-2 py-2 bg-white font-semibold text-slate-800">
                    <option value="all" @selected($sessionId === 'all')>All sessions</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" @selected((string) $sessionId === (string) $s->id)>{{ $s->name }}{{ $s->id === $currentSessionId ? ' (current)' : '' }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('fees.assign') }}" class="bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs px-3.5 py-2.5 rounded-xl border border-slate-300 shadow-xs transition flex items-center space-x-1.5">
                <i class="fa-solid fa-user-check text-purple-700"></i>
                <span>Assign Fees</span>
            </a>
            @can('fees.configure')
            <button type="button" data-toggle="modal" data-target="#addFeeGroupModal" class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs px-4 py-2.5 rounded-xl shadow-sm transition flex items-center space-x-2 cursor-pointer" style="background: linear-gradient(135deg, #047857 0%, #059669 100%); color: #ffffff;">
                <i class="fa-solid fa-plus" style="color: #ffffff;"></i>
                <span>Add Fee Group</span>
            </button>
            @endcan
        </div>
    </div>

    <!-- Overview Stats Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-1">
            <div class="flex items-center justify-between text-slate-600">
                <span class="text-[10px] font-bold uppercase tracking-wider">Groups</span>
                <i class="fa-solid fa-layer-group text-emerald-700"></i>
            </div>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $groups->count() }}</div>
            <p class="text-[11px] text-slate-600">{{ $sessionId === 'all' ? 'All sessions' : 'Session ' . $sessionName($sessionId) }}</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-1">
            <div class="flex items-center justify-between text-slate-600">
                <span class="text-[10px] font-bold uppercase tracking-wider">Fee Heads Used</span>
                <i class="fa-solid fa-tags text-blue-600"></i>
            </div>
            <div class="text-xl font-black text-blue-700 font-mono">{{ $groups->flatMap->feeTypes->pluck('fee_head_id')->filter()->unique()->count() }}</div>
            <p class="text-[11px] text-slate-600">Distinct heads across these groups</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-1">
            <div class="flex items-center justify-between text-slate-600">
                <span class="text-[10px] font-bold uppercase tracking-wider">Students With These Fees</span>
                <i class="fa-solid fa-user-graduate text-purple-600"></i>
            </div>
            <div class="text-xl font-black text-purple-700 font-mono">{{ $groups->sum(fn($g) => $g->assigned_students_count) }}</div>
            <p class="text-[11px] text-slate-600">Counted once per group</p>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm space-y-1">
            <div class="flex items-center justify-between text-slate-600">
                <span class="text-[10px] font-bold uppercase tracking-wider">Groups With Class Prices</span>
                <i class="fa-solid fa-school text-amber-600"></i>
            </div>
            <div class="text-xl font-black text-slate-900 font-mono">{{ $groups->filter(fn ($g) => $g->has_class_prices)->count() }}</div>
            <p class="text-[11px] text-slate-600">Different price for some classes</p>
        </div>
    </div>

    <!-- Fee Groups Table -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <h3 class="font-bold text-sm text-slate-800">Fee Groups ({{ $groups->count() }})</h3>
            <input type="text" id="groupSearchInput" placeholder="Filter fee groups..." class="text-xs px-3 py-1.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-emerald-500" oninput="filterFeeGroupsTable()">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs" id="feeGroupsTable">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4" style="width: 40px;">#</th>
                        <th class="py-3 px-4" style="min-width: 200px;">Fee Group</th>
                        <th class="py-3 px-4">Fee Heads &amp; Prices</th>
                        <th class="py-3 px-4 text-center">Students</th>
                        <th class="py-3 px-4 text-right">Per Student</th>
                        <th class="py-3 px-4 text-right" style="min-width: 210px;">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($groups as $idx => $fg)
                        @php
                            [$minTotal, $maxTotal] = $fg->student_total_range;
                            $assignedCount = $fg->assigned_students_count;
                        @endphp
                        <tr class="hover:bg-slate-50 transition fee-group-row align-top">
                            <td class="py-3.5 px-4 font-semibold text-slate-500">{{ $idx + 1 }}</td>
                            <td class="py-3.5 px-4">
                                <div class="text-sm font-bold text-slate-900 group-name-cell">{{ $fg->name }}</div>
                                @if($fg->description)
                                    <div class="text-[11px] text-slate-500 mt-0.5 line-clamp-1">{{ $fg->description }}</div>
                                @endif
                                <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                    <span class="bg-indigo-50 text-indigo-700 font-semibold px-1.5 py-0.5 rounded">{{ $fg->session?->name ?? 'No session' }}</span>
                                    @if($assignedCount > 0)
                                        <span class="bg-emerald-50 text-emerald-700 font-bold px-1.5 py-0.5 rounded"><i class="fa-solid fa-lock text-[9px]"></i> In use</span>
                                    @else
                                        <span class="bg-amber-50 text-amber-700 font-semibold px-1.5 py-0.5 rounded">Not assigned</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex flex-wrap gap-1.5 max-w-xl">
                                    @forelse($fg->feeTypes as $ft)
                                        <div class="bg-white border border-slate-200 rounded-lg p-1.5 text-[11px] shadow-2xs">
                                            <div class="font-bold text-slate-800">{{ $ft->name }}</div>
                                            @foreach($ft->feeMasters->sortBy(fn ($m) => $m->class_id ?? 0) as $m)
                                                <div class="flex items-center justify-between gap-3 text-[10.5px]">
                                                    <span class="text-slate-500">{{ $m->class_id ? ($m->schoolClass->name ?? 'Class #' . $m->class_id) : 'All classes' }}</span>
                                                    <span class="font-mono text-emerald-700 font-bold">₹{{ number_format($m->amount, 2) }}</span>
                                                </div>
                                            @endforeach
                                            @php $firstDue = $ft->feeMasters->pluck('due_date')->filter()->min(); @endphp
                                            @if($firstDue)
                                                <div class="text-[9.5px] text-slate-500 mt-0.5">Due {{ \Carbon\Carbon::parse($firstDue)->format('d M Y') }}</div>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-slate-500 italic text-xs">No fee heads</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center font-mono font-bold text-slate-700">{{ $assignedCount ?: '—' }}</td>
                            <td class="py-3.5 px-4 text-right font-black text-slate-900 font-mono text-sm whitespace-nowrap">
                                @if(abs($maxTotal - $minTotal) < 0.01)
                                    ₹{{ number_format($maxTotal, 2) }}
                                @else
                                    ₹{{ number_format($minTotal, 0) }}–{{ number_format($maxTotal, 0) }}
                                    <div class="text-[9.5px] font-semibold text-slate-500">depends on class</div>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                @can('fees.configure')
                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                    <button type="button" onclick="openQuickAssignModal({{ $fg->id }}, @js($fg->name))" class="inline-flex items-center gap-1 bg-purple-50 hover:bg-purple-100 text-purple-700 font-bold text-xs px-2.5 py-1.5 rounded-lg border border-purple-200 transition" title="Give these fees to students">
                                        <i class="fa-solid fa-user-plus text-[10px]"></i><span>Assign</span>
                                    </button>
                                    <button type="button" onclick="openEditModal({{ $fg->id }})" class="inline-flex items-center gap-1 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 transition" title="Edit">
                                        <i class="fa-solid fa-pen-to-square text-[10px]"></i><span>Edit</span>
                                    </button>
                                    <button type="button" onclick="openCopyModal({{ $fg->id }}, @js($fg->name), {{ (int) $fg->session_id }})" class="inline-flex items-center gap-1 bg-slate-50 hover:bg-slate-100 text-slate-700 font-bold text-xs px-2.5 py-1.5 rounded-lg border border-slate-200 transition" title="Copy this structure to another session">
                                        <i class="fa-solid fa-calendar-plus text-[10px]"></i><span>Copy to session</span>
                                    </button>
                                    <form action="{{ route('fees.groups.clone', $fg->id) }}" method="POST" class="inline" onsubmit="return confirm('Make a copy of this group in the same session?');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center bg-slate-50 hover:bg-slate-100 text-slate-600 text-xs p-1.5 rounded-lg border border-slate-200 transition" title="Copy in the same session"><i class="fa-solid fa-copy text-[11px]"></i></button>
                                    </form>
                                    <form action="{{ route('fees.groups.delete', $fg->id) }}" method="POST" class="inline" onsubmit="return confirm('Delete this fee group?');">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs p-1.5 rounded-lg border border-rose-200 transition" title="Delete (only when not assigned)"><i class="fa-solid fa-trash-can text-[11px]"></i></button>
                                    </form>
                                </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-8 text-slate-400">
                                <i class="fa-solid fa-folder-open text-3xl mb-2 text-slate-300 block"></i>
                                No fee groups in this session. Click "Add Fee Group", or copy a group from another session.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- ============================ ADD / EDIT GROUP ============================ --}}
@foreach(['add' => ['title' => 'New Fee Group', 'action' => route('fees.groups.store'), 'submit' => 'Create Fee Group', 'colour' => 'emerald'], 'edit' => ['title' => 'Edit Fee Group', 'action' => '', 'submit' => 'Save Changes', 'colour' => 'blue']] as $mode => $cfg)
<div class="modal fade" id="{{ $mode }}FeeGroupModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white px-5 py-4 border-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-{{ $cfg['colour'] }}-700 text-white flex items-center justify-center font-bold text-sm"><i class="fa-solid fa-layer-group"></i></div>
                    <div>
                        <h5 class="modal-title font-bold text-base leading-tight text-white">{{ $cfg['title'] }}</h5>
                        <p class="text-[11px] text-slate-300 font-normal">To price a head differently for some classes, add another row with the same head and choose the class.</p>
                    </div>
                </div>
                <button type="button" class="close text-white opacity-80 hover:opacity-100" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="{{ $cfg['action'] }}" method="POST" id="{{ $mode }}FeeGroupForm">
                @csrf
                <div class="modal-body p-5 space-y-4 text-xs">
                    @if($mode === 'edit')
                        <div id="edit_lock_warning" class="alert alert-warning py-2.5 px-3 rounded-lg text-xs" style="display: none;">
                            <i class="fa-solid fa-lock mr-1.5"></i>
                            <span><strong id="edit_assigned_count">0</strong> student(s) have fees from this group. Prices they already have are locked here — use <strong>Revise price</strong> to change one for everyone (with a reason). You can still rename heads, change due dates and add new heads.</span>
                        </div>
                    @endif
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-bold text-slate-700 mb-1" for="{{ $mode }}_group_name">Group name <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" id="{{ $mode }}_group_name" required placeholder="e.g. Tuition Fees" class="form-control form-control-sm font-semibold">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1" for="{{ $mode }}_group_session">Session</label>
                            <select name="session_id" id="{{ $mode }}_group_session" class="form-control form-control-sm font-semibold">
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" @selected($s->id === ($sessionId !== 'all' ? (int) $sessionId : $currentSessionId))>{{ $s->name }}{{ $s->id === $currentSessionId ? ' (current)' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="{{ $mode }}_group_description">Notes</label>
                        <textarea name="description" id="{{ $mode }}_group_description" rows="2" placeholder="Optional" class="form-control form-control-sm"></textarea>
                    </div>

                    <div class="border border-slate-200 rounded-xl p-3 bg-slate-50 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-slate-800"><i class="fa-solid fa-list-ol text-{{ $cfg['colour'] }}-600 mr-1"></i> Fee heads &amp; prices</span>
                            <button type="button" onclick="addFeeRow('{{ $mode }}')" class="btn btn-xs btn-outline-{{ $mode === 'add' ? 'success' : 'primary' }} font-bold px-2 py-1">
                                <i class="fa-solid fa-plus mr-1"></i> Add row
                            </button>
                        </div>
                        <div class="table-responsive bg-white rounded-lg border border-slate-200 overflow-hidden">
                            <table class="table table-sm mb-0 text-xs">
                                <thead class="bg-slate-100 text-slate-600 font-bold text-[10px] uppercase">
                                    <tr>
                                        <th style="padding: 8px 10px;">Fee head *</th>
                                        <th style="padding: 8px 10px; width: 170px;">Applies to</th>
                                        <th style="padding: 8px 10px; width: 120px;">Amount (₹) *</th>
                                        <th style="padding: 8px 10px; width: 140px;">Due date *</th>
                                        <th style="padding: 8px 10px; width: 100px;">Own fine (₹)</th>
                                        <th style="padding: 8px 10px; width: 90px;" class="text-center"></th>
                                    </tr>
                                </thead>
                                <tbody id="{{ $mode }}-fee-rows"></tbody>
                            </table>
                        </div>
                        <p class="text-[11px] text-slate-500 px-1">A price for a specific class replaces the "All classes" price of the same head for students in that class. "Own fine" is a one-time late fee for this head; leave 0 to use the school's fine rules.</p>
                    </div>
                </div>
                <div class="modal-footer bg-slate-50 px-5 py-3 border-t border-slate-200 flex items-center justify-between">
                    <button type="button" class="btn btn-sm btn-outline-secondary px-4 font-bold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-{{ $mode === 'add' ? 'success' : 'primary' }} font-bold px-4"><i class="fa-solid fa-check mr-1.5"></i> {{ $cfg['submit'] }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

{{-- ============================ REVISE PRICE ============================ --}}
<div class="modal fade" id="reviseModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <form action="" method="POST" id="reviseForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold"><i class="fa-solid fa-pen-ruler text-blue-600 mr-1.5"></i> Revise price</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body text-xs space-y-3">
                    <p class="mb-0"><strong id="revise_label"></strong> — currently <strong id="revise_current" class="font-mono"></strong>, given to <strong id="revise_count"></strong> student(s).</p>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="revise_amount">New amount (₹) *</label>
                        <input type="number" step="0.01" min="0" name="amount" id="revise_amount" required class="form-control form-control-sm font-mono">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="revise_reason">Reason *</label>
                        <input type="text" name="reason" id="revise_reason" required minlength="3" maxlength="255" placeholder="e.g. Board-approved fee change" class="form-control form-control-sm">
                    </div>
                    <p class="text-slate-500 mb-0">Applies to every student who has this price, keeping their discount. Students who already paid more than the new amount are left unchanged and reported.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary font-bold">Apply new price</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ============================ COPY TO SESSION ============================ --}}
<div class="modal fade" id="copyModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <form action="" method="POST" id="copyForm">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title font-bold"><i class="fa-solid fa-calendar-plus text-emerald-600 mr-1.5"></i> Copy to another session</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body text-xs space-y-3">
                    <p class="mb-0">Copies <strong id="copy_group_name"></strong> with all its heads, per-class prices and fines. Due dates move forward by the gap between the two sessions (one year if their dates are not set). Nothing is assigned to students.</p>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1" for="copy_session_id">Copy into session *</label>
                        <select name="session_id" id="copy_session_id" required class="form-control form-control-sm font-semibold">
                            @foreach($sessions as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}{{ $s->id === $currentSessionId ? ' (current)' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success font-bold">Copy structure</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ============================ QUICK ASSIGN ============================ --}}
<div class="modal fade" id="quickAssignModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-2xl overflow-hidden">
            <div class="modal-header bg-slate-900 text-white px-5 py-4 border-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-purple-700 text-white flex items-center justify-center font-bold text-sm"><i class="fa-solid fa-user-plus"></i></div>
                    <div>
                        <h5 class="modal-title font-bold text-base leading-tight text-white">Assign <span id="assign_group_name">—</span></h5>
                        <p class="text-[11px] text-slate-300 font-normal">Each student gets the price for their class. Students who already have a fee are not charged twice.</p>
                    </div>
                </div>
                <button type="button" class="close text-white opacity-80 hover:opacity-100" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <form action="" method="POST" id="quickAssignForm">
                @csrf
                <div class="modal-body p-5 space-y-4 text-xs">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1" for="assign_class_id">Class</label>
                            <select id="assign_class_id" class="form-control form-control-sm" onchange="onAssignClassChange()">
                                <option value="all">All classes</option>
                                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1" for="assign_section_id">Section</label>
                            <select id="assign_section_id" class="form-control form-control-sm" onchange="filterQuickAssignStudents()">
                                <option value="all">All sections</option>
                                @foreach($classes as $c)
                                    @foreach($c->sections as $sec)
                                        <option value="{{ $sec->id }}" data-class="{{ $c->id }}">{{ $c->name }} – {{ $sec->name }}</option>
                                    @endforeach
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <span class="font-bold text-slate-700">Students (<span id="eligible_count">{{ $students->count() }}</span> shown)</span>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="toggleAllAssignCheckboxes(true)" class="text-[10px] font-bold text-purple-600 hover:underline">Select shown</button>
                                <span class="text-slate-300">|</span>
                                <button type="button" onclick="toggleAllAssignCheckboxes(false)" class="text-[10px] font-bold text-slate-500 hover:underline">Clear</button>
                            </div>
                        </div>
                        <div class="border border-slate-200 rounded-xl p-2 max-h-52 overflow-y-auto bg-slate-50 space-y-1">
                            @foreach($students as $st)
                                <label class="flex items-center justify-between p-1.5 hover:bg-white rounded-lg cursor-pointer text-xs quick-student-item" data-class="{{ $st->latestEnrollment?->class_id ?? '' }}" data-sec="{{ $st->latestEnrollment?->section_id ?? '' }}">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="student_ids[]" value="{{ $st->id }}" checked class="quick-st-check rounded text-purple-600" onchange="schedulePreview()">
                                        <span class="font-bold text-slate-800">{{ $st->first_name }} {{ $st->last_name }}</span>
                                        <span class="text-[10px] text-slate-400 font-mono">({{ $st->admission_no }})</span>
                                    </span>
                                    <span class="text-[10px] font-bold bg-slate-100 text-slate-600 px-2 py-0.5 rounded">{{ $st->latestEnrollment?->schoolClass?->name ?? '—' }} {{ $st->latestEnrollment?->section?->name ?? '' }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <label class="flex items-start gap-2 cursor-pointer">
                        <input type="checkbox" name="skip_past_due" value="1" id="assign_skip_past_due" class="mt-0.5" onchange="schedulePreview()">
                        <span><strong>Skip fees already past their due date</strong> — for students joining mid-year, so they only get the instalments still ahead.</span>
                    </label>

                    <div id="assign_preview" class="rounded-lg border border-purple-200 bg-purple-50 p-3 text-purple-900 font-semibold" aria-live="polite">Choose students to see what will be assigned.</div>
                </div>
                <div class="modal-footer bg-slate-50 px-5 py-3 border-t border-slate-200 flex items-center justify-between">
                    <a href="{{ route('fees.assign') }}" id="full_assign_matrix_link" class="text-xs font-bold text-purple-600 hover:text-purple-800"><i class="fa-solid fa-up-right-from-square mr-1"></i> Assign Fees page</a>
                    <button type="submit" id="assign_submit" class="btn btn-sm font-bold px-4 text-white" style="background: #9333ea;"><i class="fa-solid fa-check-double mr-1.5"></i> Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<datalist id="feeTypeCatalog">
    @foreach($allFeeTypes as $type)
        <option value="{{ $type }}">
    @endforeach
</datalist>
@endsection

@push('scripts')
<script>
    var CLASSES = @json($classOptions);
    var DEFAULT_DUE = @json(now()->addDays(30)->toDateString());
    var rowIndex = 0;
    var currentGroup = null;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

    function classSelect(name, selected, locked) {
        var opts = '<option value="">All classes</option>' + CLASSES.map(function (c) {
            return '<option value="' + c.id + '"' + (String(selected) === String(c.id) ? ' selected' : '') + '>' + esc(c.name) + '</option>';
        }).join('');
        if (locked) {
            // disabled selects are not submitted: send the value in a hidden field
            return '<select class="form-control form-control-sm" disabled>' + opts + '</select><input type="hidden" name="' + name + '" value="' + (selected || '') + '">';
        }
        return '<select name="' + name + '" class="form-control form-control-sm">' + opts + '</select>';
    }

    function addFeeRow(mode, row) {
        row = row || {};
        var i = rowIndex++;
        var locked = row.assigned > 0;
        var tr = document.createElement('tr');
        tr.className = 'fee-row';
        tr.innerHTML =
            '<td style="padding:6px 10px;">' + (row.fee_master_id ? '<input type="hidden" name="fees[' + i + '][fee_master_id]" value="' + row.fee_master_id + '">' : '') +
                '<input type="text" name="fees[' + i + '][fee_type_name]" value="' + esc(row.name || '') + '" list="feeTypeCatalog" required placeholder="e.g. Tuition Fee" class="form-control form-control-sm font-semibold"></td>' +
            '<td style="padding:6px 10px;">' + classSelect('fees[' + i + '][class_id]', row.class_id, locked) + '</td>' +
            '<td style="padding:6px 10px;"><input type="number" step="0.01" min="0" name="fees[' + i + '][amount]" value="' + (row.amount != null ? row.amount : '') + '" ' + (locked ? 'readonly title="Use Revise price"' : '') + ' required class="form-control form-control-sm font-mono font-bold text-success"></td>' +
            '<td style="padding:6px 10px;"><input type="date" name="fees[' + i + '][due_date]" value="' + esc(row.due_date ? String(row.due_date).substring(0, 10) : DEFAULT_DUE) + '" required class="form-control form-control-sm"></td>' +
            '<td style="padding:6px 10px;"><input type="number" step="0.01" min="0" name="fees[' + i + '][fine_amount]" value="' + (row.fine_amount != null ? row.fine_amount : 0) + '" class="form-control form-control-sm font-mono"></td>' +
            '<td style="padding:6px 10px;" class="text-center">' + (locked
                ? '<button type="button" class="btn btn-xs btn-outline-primary font-bold" onclick="openRevise(' + row.fee_master_id + ', ' + esc(JSON.stringify(row.name)) + ', ' + row.amount + ', ' + row.assigned + ')">Revise price</button>'
                : '<button type="button" class="btn btn-xs btn-outline-danger" onclick="this.closest(\'tr\').remove()" title="Remove row"><i class="fa-solid fa-times"></i></button>') +
            '</td>';
        document.getElementById(mode + '-fee-rows').appendChild(tr);
    }

    document.addEventListener('show.bs.modal', function (e) {
        if (e.target.id === 'addFeeGroupModal' && !document.querySelector('#add-fee-rows .fee-row')) {
            addFeeRow('add', { amount: '' });
        }
    });

    function filterFeeGroupsTable() {
        var term = document.getElementById('groupSearchInput').value.toLowerCase().trim();
        document.querySelectorAll('.fee-group-row').forEach(function (r) {
            var cell = r.querySelector('.group-name-cell');
            r.style.display = (cell ? cell.innerText.toLowerCase() : '').includes(term) ? '' : 'none';
        });
    }

    function openEditModal(groupId) {
        document.getElementById('editFeeGroupForm').action = '/school/fee-groups/' + groupId + '/update';
        fetch('/school/fee-groups/' + groupId + '/data', { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var g = data.group;
                currentGroup = g;
                document.getElementById('edit_group_name').value = g.name;
                document.getElementById('edit_group_description').value = g.description || '';
                var sessionSel = document.getElementById('edit_group_session');
                sessionSel.value = g.session_id || '';
                sessionSel.disabled = g.assigned_students_count > 0;
                var hiddenSession = document.getElementById('edit_session_hidden');
                if (hiddenSession) hiddenSession.remove();
                if (sessionSel.disabled) {
                    sessionSel.insertAdjacentHTML('afterend', '<input type="hidden" id="edit_session_hidden" name="session_id" value="' + (g.session_id || '') + '">');
                }
                var warn = document.getElementById('edit_lock_warning');
                warn.style.display = g.assigned_students_count > 0 ? 'block' : 'none';
                document.getElementById('edit_assigned_count').innerText = g.assigned_students_count;
                var body = document.getElementById('edit-fee-rows');
                body.innerHTML = '';
                (g.fee_heads || []).forEach(function (h) { addFeeRow('edit', h); });
                if (!(g.fee_heads || []).length) addFeeRow('edit', {});
                $('#editFeeGroupModal').modal('show');
            })
            .catch(function () { alert('Could not load this fee group.'); });
    }

    function openRevise(masterId, name, amount, count) {
        document.getElementById('reviseForm').action = '/school/fee-masters/' + masterId + '/revise';
        document.getElementById('revise_label').innerText = name;
        document.getElementById('revise_current').innerText = '₹' + Number(amount).toLocaleString('en-IN', { minimumFractionDigits: 2 });
        document.getElementById('revise_count').innerText = count;
        document.getElementById('revise_amount').value = amount;
        document.getElementById('revise_reason').value = '';
        $('#reviseModal').modal('show');
    }

    function openCopyModal(groupId, name, sessionId) {
        document.getElementById('copyForm').action = '/school/fee-groups/' + groupId + '/copy-to-session';
        document.getElementById('copy_group_name').innerText = name;
        var sel = document.getElementById('copy_session_id');
        Array.from(sel.options).forEach(function (o) { o.disabled = String(o.value) === String(sessionId); });
        var firstOther = Array.from(sel.options).find(function (o) { return !o.disabled; });
        if (firstOther) sel.value = firstOther.value;
        $('#copyModal').modal('show');
    }

    // ---- Quick assign -------------------------------------------------------
    var assignGroupId = null, previewTimer = null;

    function openQuickAssignModal(groupId, groupName) {
        assignGroupId = groupId;
        document.getElementById('quickAssignForm').action = '/school/fee-groups/' + groupId + '/assign';
        document.getElementById('assign_group_name').innerText = groupName;
        document.getElementById('full_assign_matrix_link').href = '/school/assign-fees?fee_group_id=' + groupId;
        document.getElementById('assign_class_id').value = 'all';
        document.getElementById('assign_section_id').value = 'all';
        var skipDue = document.getElementById('assign_skip_past_due');
        if (skipDue) skipDue.checked = false;
        filterQuickAssignStudents();
        toggleAllAssignCheckboxes(true);
        $('#quickAssignModal').modal('show');
    }

    function onAssignClassChange() {
        var cls = document.getElementById('assign_class_id').value;
        var secSel = document.getElementById('assign_section_id');
        Array.from(secSel.options).forEach(function (o) {
            o.hidden = o.value !== 'all' && cls !== 'all' && o.getAttribute('data-class') !== cls;
        });
        secSel.value = 'all';
        filterQuickAssignStudents();
    }

    function filterQuickAssignStudents() {
        var cls = document.getElementById('assign_class_id').value;
        var sec = document.getElementById('assign_section_id').value;
        var shown = 0;
        document.querySelectorAll('.quick-student-item').forEach(function (item) {
            var ok = (cls === 'all' || item.getAttribute('data-class') === cls) && (sec === 'all' || item.getAttribute('data-sec') === sec);
            item.style.display = ok ? 'flex' : 'none';
            // Hidden students must not be assigned: disabled inputs are not submitted.
            item.querySelector('.quick-st-check').disabled = !ok;
            if (ok) shown++;
        });
        document.getElementById('eligible_count').innerText = shown;
        schedulePreview();
    }

    function toggleAllAssignCheckboxes(checked) {
        document.querySelectorAll('.quick-st-check:not(:disabled)').forEach(function (cb) { cb.checked = checked; });
        schedulePreview();
    }

    function schedulePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(loadPreview, 250);
    }

    function loadPreview() {
        if (!assignGroupId) return;
        var ids = Array.from(document.querySelectorAll('.quick-st-check:checked:not(:disabled)')).map(function (cb) { return cb.value; });
        var box = document.getElementById('assign_preview');
        var btn = document.getElementById('assign_submit');
        if (!ids.length) { box.innerText = 'No students selected.'; btn.disabled = true; return; }
        var qs = ids.map(function (id) { return 'student_ids[]=' + encodeURIComponent(id); }).join('&');
        if (document.getElementById('assign_skip_past_due').checked) qs += '&skip_past_due=1';
        fetch('/school/fee-groups/' + assignGroupId + '/assign-preview?' + qs, { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (p) {
                var parts = [ids.length + ' student(s): ' + p.created + ' new fee item(s), ₹' + Number(p.amount).toLocaleString('en-IN', { minimumFractionDigits: 2 }) + '.'];
                if (p.already) parts.push(p.already + ' already assigned (skipped).');
                if (p.past_due) parts.push(p.past_due + ' past due (skipped).');
                if (p.no_price) parts.push(p.no_price + ' with no price for the student\'s class (skipped).');
                box.innerText = parts.join(' ');
                btn.disabled = p.created === 0;
            })
            .catch(function () { box.innerText = 'Could not load the preview.'; });
    }
</script>
@endpush
