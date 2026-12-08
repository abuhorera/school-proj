@extends('layouts.app')
@section('flash_success_handled', '1')
@section('flash_handled', '1')

@section('title', 'Collect Fees - POS Counter')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/collect-compat.css') }}?v={{ @filemtime(public_path('css/collect-compat.css')) }}">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="{{ asset('css/collect-page.css') }}?v={{ @filemtime(public_path('css/collect-page.css')) }}">
@endpush

@section('content')
<div class="w-full space-y-6">
    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="pos-notifications alert alert-success alert-dismissible fade show d-flex align-items-center mb-0 shadow-xs" role="alert" style="border-radius: 10px; padding: 14px 18px;">
            <i class="fas fa-check-circle mr-2 text-success" style="font-size: 1.15rem;"></i>
            <div class="flex-grow-1 font-weight-semibold">{{ session('success') }}</div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif
    @if($errors->any() || session('error'))
        <div class="pos-notifications alert alert-danger alert-dismissible fade show d-flex align-items-start mb-0 shadow-xs" role="alert" style="border-radius: 10px; padding: 14px 18px;">
            <i class="fas fa-exclamation-triangle mr-2 text-danger mt-1" style="font-size: 1.15rem;"></i>
            <div class="flex-grow-1 font-weight-semibold">
                <div>Action could not be completed:</div>
                <ul class="mb-0 pl-3 small">
                    @if(session('error'))<li>{{ session('error') }}</li>@endif
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close" style="outline: none;">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <div id="pos-toasts" role="status" aria-live="polite"></div>

    {{-- Top Action Bar --}}
    <div class="pos-top-bar d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <h3 class="mb-0 font-weight-bold" style="font-size: 1.5rem; color: #0f172a;">
                Collect Student Fees
            </h3>
            <span class="badge badge-primary px-2.5 py-1 text-xs rounded-pill ml-2 font-weight-bold">
                <i class="fas fa-cash-register mr-1"></i> POS Counter
            </span>
            <button type="button" class="btn btn-xs tpl-btn-ghost ml-2 px-3 py-1 rounded-pill" onclick="toggleRapidMode()" id="rapidModeBtn" style="font-size: 0.75rem;" title="Show the keyboard shortcuts (F2 / F4 / F9)" aria-expanded="false" aria-controls="rapid-help">
                <i class="fas fa-keyboard text-warning mr-1"></i> Keyboard shortcuts
            </button>
        </div>
        <div>
            @if($selectedStudent)
                <a class="btn btn-sm tpl-btn-ghost font-weight-semibold px-3 py-1.5" href="{{ route('fees.collect') }}">
                    <i class="fas fa-arrow-left mr-1"></i> Back
                </a>
            @else
                <a class="btn btn-sm tpl-btn-ghost font-weight-semibold px-3 py-1.5" href="{{ route('fees.dashboard') }}">
                    <i class="fas fa-arrow-left mr-1"></i> Dashboard
                </a>
            @endif
        </div>
    </div>

    <div id="rapid-help" class="pos-rapid-help" style="display:none;" role="note">
        <strong>Keyboard shortcuts</strong> &nbsp;
        <kbd>F2</kbd> search for a student &nbsp; <kbd>F4</kbd> pay by cash &nbsp; <kbd>F9</kbd> open the payment form &nbsp; <kbd>Esc</kbd> close a form
    </div>

    {{-- Filter Card --}}
    <div class="tpl-card no-hover pos-filter-card">
        <div class="tpl-card-head">
            <h5 class="tpl-card-title">
                <i class="fas fa-filter text-primary mr-2"></i> Find a Student
            </h5>
        </div>
        <div class="tpl-card-body">
            <form action="{{ route('fees.collect') }}" class="tpl-form tpl-filter" method="GET">
                <div class="find-search">
                    <label class="font-weight-semibold small text-muted mb-1 d-block" for="admission_no_input">Search by name or admission no. <kbd class="find-key">F2</kbd></label>
                    <div class="find-box">
                        <i class="fas fa-search find-icon" aria-hidden="true"></i>
                        <input type="text" name="search" id="admission_no_input" value="{{ request('search', request('admission_no', $selectedStudent?->admission_no)) }}" placeholder="Start typing a name or admission number…" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="find-results" aria-autocomplete="list" class="form-control">
                        <ul id="find-results" class="find-results" role="listbox" hidden></ul>
                    </div>
                    <div class="find-status small text-muted" id="find-status" role="status" aria-live="polite"></div>
                </div>
                <div class="row align-items-end">
                    <div class="col-md-3 mb-2">
                        <label class="font-weight-semibold small text-muted mb-1 d-block" for="class_id">Class</label>
                        <select class="form-control form-control-sm" id="class_id" name="class_id">
                            <option value="">-- All Classes --</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" {{ (int) ($found['class_id'] ?? request('class_id')) === (int) $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-2">
                        <label class="font-weight-semibold small text-muted mb-1 d-block" for="section_id">Section</label>
                        <select class="form-control form-control-sm" id="section_id" name="section_id">
                            <option value="">-- All Sections --</option>
                            @foreach($sections as $sec)
                                <option value="{{ $sec->id }}" {{ (int) ($found['section_id'] ?? 0) === (int) $sec->id ? 'selected' : '' }}>{{ $sec->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6 mb-2 d-flex">
                        <button class="btn btn-sm tpl-btn-primary flex-grow-1 mr-1" type="submit">
                            <i class="fas fa-search mr-1"></i> Find
                        </button>
                        <a class="btn btn-sm tpl-btn-ghost px-3" href="{{ route('fees.collect') }}">Clear</a>
                    </div>
                    <div class="col-12">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="due_only" name="due_only" value="1" {{ request()->boolean('due_only') ? 'checked' : '' }}>
                            <label class="custom-control-label small text-muted" for="due_only">Only students who owe fees</label>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    @foreach($found['notes'] ?? [] as $note)
        <div class="alert alert-warning py-2 small mb-3" role="alert">{{ $note }}</div>
    @endforeach

    {{-- CONDITIONAL DISPLAY: SELECTED STUDENT PROFILE vs FILTERED LIST vs EMPTY PROMPT --}}
    @if($selectedStudent)
        {{-- Session Scope Switcher Bar & Shift Register Badge (Exact match to demo) --}}
        <div class="pos-session-bar d-flex flex-wrap justify-content-between align-items-center pt-1 pb-1">
            <div class="btn-group btn-group-sm">
                <a class="btn {{ request('fees_scope') !== 'session' ? 'btn-primary' : 'btn-outline-secondary' }} px-3 py-1.5 font-weight-bold" href="{{ route('fees.collect', ['admission_no' => $selectedStudent->admission_no]) }}">
                    <i class="fas fa-history mr-1"></i> All years
                </a>
                <a class="btn {{ request('fees_scope') === 'session' ? 'btn-primary' : 'btn-outline-secondary' }} px-3 py-1.5 font-weight-bold" href="{{ route('fees.collect', ['admission_no' => $selectedStudent->admission_no, 'fees_scope' => 'session']) }}">
                    <i class="fas fa-filter mr-1"></i> This session
                </a>
            </div>
            <div class="d-flex align-items-center">
                @if(isset($activeShift) && $activeShift)
                    <a href="{{ route('fees.shifts') }}" class="btn btn-sm btn-outline-success font-weight-bold d-inline-flex align-items-center shadow-xs mr-3" title="View Shift Register">
                        <span class="badge badge-success mr-2 py-1 px-1.5"><i class="fas fa-cash-register mr-1"></i> Shift #{{ $activeShift->id }} Open</span>
                        <span class="text-dark small">Drawer: <strong>₹{{ number_format($activeShift->expected_cash, 2) }}</strong></span>
                    </a>
                @else
                    <a href="{{ route('fees.shifts') }}" class="btn btn-sm btn-outline-secondary font-weight-bold d-inline-flex align-items-center shadow-xs mr-3" title="Manage Shift Drawer">
                        <i class="fas fa-cash-register mr-1 text-muted"></i> <span class="small">Shift Register</span>
                    </a>
                @endif
            </div>
        </div>

        {{-- SIBLING CONCESSION DETECTION BANNER --}}
        @foreach($pendingConcessions ?? [] as $pc)
            <div class="alert alert-info border-info d-flex flex-wrap align-items-center justify-content-between p-3 rounded-xl mb-3 shadow-sm">
                <div>
                    <div class="font-weight-bold text-dark"><i class="fas fa-hourglass-half mr-1"></i> Concession waiting for approval: {{ $pc->discount?->label }} — ₹{{ number_format((float) $pc->amount, 2) }}</div>
                    <div class="small text-muted">Asked by {{ $pc->requester?->name ?? '—' }} on {{ $pc->created_at?->format('d M Y H:i') }}. Reason: {{ $pc->reason }}. Not applied to the balance until approved.</div>
                </div>
                <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap:6px">
                    @if(Gate::allows('fees.concession.approve') && (int) $pc->requested_by !== (int) auth()->id())
                        <form method="POST" action="{{ route('fees.concessions.approve', $pc->id) }}">@csrf<button class="btn btn-sm btn-success font-weight-bold">Approve</button></form>
                        <form method="POST" action="{{ route('fees.concessions.reject', $pc->id) }}" class="d-flex" style="gap:4px">@csrf
                            <input name="decision_note" required minlength="3" maxlength="500" placeholder="Why rejected *" class="form-control form-control-sm" style="width:160px">
                            <button class="btn btn-sm btn-outline-danger font-weight-bold">Reject</button>
                        </form>
                    @elseif(Gate::allows('fees.concession.approve'))
                        <span class="small text-muted">Your request — another approver decides.</span>
                    @else
                        <span class="badge badge-info">Awaiting approval</span>
                    @endif
                    @if((int) $pc->requested_by === (int) auth()->id())
                        <form method="POST" action="{{ route('fees.concessions.cancel', $pc->id) }}" onsubmit="return confirm('Withdraw this request?')">@csrf<button class="btn btn-sm btn-link text-muted">Withdraw</button></form>
                    @endif
                </div>
            </div>
        @endforeach

        @if(isset($detectedSiblings) && $detectedSiblings->count() > 0)
            <div class="pos-sibling-banner alert alert-warning border-warning d-flex flex-wrap align-items-center justify-content-between p-3 rounded-xl mb-4 shadow-sm">
                <div class="d-flex align-items-center">
                    <div class="mr-3 bg-warning text-white rounded-circle p-2 d-flex align-items-center justify-content-center shadow-xs" style="width: 42px; height: 42px; min-width: 42px;">
                        <i class="fas fa-user-friends font-weight-bold"></i>
                    </div>
                    <div>
                        <div class="font-weight-bold text-dark mb-0.5">
                            Sibling Auto-Detected:
                            @foreach($detectedSiblings as $sib)
                                <span class="badge badge-light border text-dark font-weight-bold ml-1">
                                    {{ $sib->first_name }} {{ $sib->last_name }} ({{ $sib->latestEnrollment->schoolClass->name ?? 'Class' }})
                                </span>
                            @endforeach
                        </div>
                        <div class="text-muted small">
                            Same parent phone number on record.
                            @if($siblingDiscount) The school's sibling discount is {{ $siblingDiscount->label }}{{ $siblingDiscount->needs_approval ? ' (needs approval)' : '' }}.
                            @else No sibling discount type is set up — add one in Discounts & Concessions. @endif
                        </div>
                    </div>
                </div>
                @if($siblingDiscount)
                <button type="button" class="btn btn-sm btn-warning font-weight-bold shadow-xs px-3 mt-2 mt-md-0" onclick="quickApplySiblingConcession({{ $siblingDiscount->id }})">
                    <i class="fas fa-tags mr-1"></i> Give {{ $siblingDiscount->label }}
                </button>
                @endif
            </div>
        @endif

        {{-- STUDENT BAR: who this is, what is due now, the numbers behind it --}}
        @php
            $enr = $selectedStudent->latestEnrollment;
            $dueNow = round((float) $balanceDue + (float) $totalFine, 2);
            $openItems = $groupedAllocations->flatten(1)->filter(fn ($a) => $a->balance > 0 || (float) ($fineDue[$a->id] ?? 0) > 0)->count();
            $settledItems = $groupedAllocations->flatten(1)->count() - $openItems;
        @endphp
        <section class="pos-student-bar" id="student-bar" aria-label="Student and amount due">
            <div class="psb-identity">
                @if($selectedStudent->photo)
                    <img src="{{ $selectedStudent->photo }}" alt="" class="psb-avatar">
                @else
                    <div class="psb-avatar psb-avatar-initials" aria-hidden="true">{{ strtoupper(mb_substr($selectedStudent->first_name, 0, 1) . mb_substr((string) $selectedStudent->last_name, 0, 1)) }}</div>
                @endif
                <div class="psb-who">
                    <h2 class="psb-name">
                        {{ $selectedStudent->first_name }} {{ $selectedStudent->last_name }}
                        @if($selectedStudent->status !== 'active')<span class="badge badge-secondary ml-1">Left · {{ $selectedStudent->status }}</span>@endif
                    </h2>
                    <div class="psb-sub">
                        <span class="font-mono font-weight-bold" id="psb-admission">{{ $selectedStudent->admission_no }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ $enr?->schoolClass?->name ?? '—' }}{{ $enr?->section ? ' (' . $enr->section->name . ')' : '' }}</span>
                        <span aria-hidden="true">·</span>
                        <span>Roll {{ $selectedStudent->roll_no ?? '—' }}</span>
                        <span aria-hidden="true">·</span>
                        <span>Session {{ \App\Models\AcademicSession::currentName() }}</span>
                    </div>
                    <div class="psb-links">
                        <a href="{{ route('students.show', $selectedStudent->id) }}" target="_blank" rel="noopener"><i class="fas fa-external-link-alt mr-1"></i>Profile</a>
                        <a href="{{ route('fees.statement', $selectedStudent->id) }}" target="_blank" rel="noopener"><i class="fas fa-file-invoice mr-1"></i>Statement</a>
                        <details class="psb-more">
                            <summary>Parent &amp; contact</summary>
                            <div class="psb-more-grid">
                                <span>Father</span><strong>{{ $selectedStudent->guardian?->father_name ?: '—' }}</strong>
                                <span>Mobile</span><strong class="font-mono">{{ $selectedStudent->guardian?->father_phone ?: '—' }}</strong>
                                <span>Date of birth</span><strong>{{ $selectedStudent->dob ? \Carbon\Carbon::parse($selectedStudent->dob)->format('d M, Y') : '—' }}</strong>
                            </div>
                        </details>
                    </div>
                </div>
            </div>

            <div class="psb-due {{ $dueNow > 0 ? 'has-due' : 'is-clear' }}" id="due-now" data-due="{{ number_format($dueNow, 2, '.', '') }}">
                <span class="psb-due-label">{{ $dueNow > 0 ? 'Due now' : 'Nothing due' }}</span>
                <span class="psb-due-amount font-mono">₹{{ number_format($dueNow, 2) }}</span>
                @if($dueNow > 0)
                    <span class="psb-due-note">Fees ₹{{ number_format($balanceDue, 2) }}@if($totalFine > 0) + late fine ₹{{ number_format($totalFine, 2) }}@endif · {{ $openItems }} item{{ $openItems === 1 ? '' : 's' }}</span>
                @else
                    <span class="psb-due-note"><i class="fas fa-check-circle mr-1"></i>All fees are settled</span>
                @endif
                @if($creditBalance > 0)
                    <span class="psb-credit" title="Money held for this student; see Fee credit below">Credit ₹{{ number_format($creditBalance, 2) }}</span>
                @endif
            </div>

            <dl class="psb-stats" aria-label="Totals for this student">
                <div><dt>Assigned</dt><dd class="font-mono">₹{{ number_format($totalAssigned, 2) }}</dd></div>
                <div><dt>Paid</dt><dd class="font-mono text-success">₹{{ number_format($totalPaid, 2) }}</dd></div>
                <div><dt>Concession</dt><dd class="font-mono">₹{{ number_format($totalConcession, 2) }}</dd></div>
                <div><dt>Late fine</dt><dd class="font-mono {{ $totalFine > 0 ? 'text-danger' : '' }}">₹{{ number_format($totalFine, 2) }}</dd></div>
            </dl>
        </section>

        {{-- FEE CREDIT: advance / overpayment kept for the student --}}
        <details class="card border mb-3 shadow-sm" id="fee-credit-card" style="border-radius: 10px;" {{ $creditBalance > 0 ? 'open' : '' }}>
            <summary class="d-flex flex-wrap align-items-center justify-content-between px-4 py-2">
                <span class="font-weight-bold text-dark">
                    <i class="fas fa-piggy-bank text-info mr-1"></i> Fee credit held:
                    <span class="font-mono {{ $creditBalance > 0 ? 'text-info' : 'text-muted' }}" id="credit-balance">₹{{ number_format($creditBalance, 2) }}</span>
                </span>
                <span class="text-muted small">Receive an advance · use credit on dues · refund</span>
            </summary>
            <div class="card-body pt-1 pb-3 px-4">
                <p class="text-muted small mb-2">Money paid ahead or beyond the fees. Spend it on dues, or <a href="{{ route('fees.refunds', ['admission_no' => $selectedStudent->admission_no]) }}" class="font-weight-bold">refund it</a>.</p>
                <div class="form-row">
                    @can('fees.collect')
                    <div class="col-lg-6 mb-2">
                        <form action="{{ route('fees.credit.advance') }}" method="POST" class="form-inline">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
                            <label class="small font-weight-bold mr-2">Receive advance</label>
                            <input type="number" step="0.01" min="0.01" name="amount" required placeholder="₹" class="form-control form-control-sm mr-1" style="width: 100px;">
                            <select name="payment_mode" class="form-control form-control-sm mr-1">
                                @foreach(array_keys(config('fees.payment_modes')) as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach
                            </select>
                            <button class="btn btn-sm btn-info font-weight-bold">Receive</button>
                        </form>
                    </div>
                    @endcan
                    @if($creditBalance > 0)
                    @can('fees.configure')
                    <div class="col-lg-6 mb-2">
                        <form action="{{ route('fees.credit.apply') }}" method="POST" class="form-inline" onsubmit="return confirm('Pay the oldest unpaid fees from this credit? No cash is taken.')">
                            @csrf
                            <input type="hidden" name="student_id" value="{{ $selectedStudent->id }}">
                            <label class="small font-weight-bold mr-2">Use credit on dues</label>
                            <input type="number" step="0.01" min="0.01" max="{{ min($creditBalance, max($balanceDue, 0.01)) }}" name="amount" required value="{{ min($creditBalance, $balanceDue) > 0 ? number_format(min($creditBalance, $balanceDue), 2, '.', '') : '' }}" class="form-control form-control-sm mr-1" style="width: 100px;">
                            <button class="btn btn-sm btn-outline-info font-weight-bold" {{ $balanceDue > 0 ? '' : 'disabled' }}>Apply</button>
                        </form>
                    </div>
                    @endcan
                    @endif
                </div>
                @if($creditEntries->count())
                    <div class="small text-muted mt-1" id="credit-history">
                        @foreach($creditEntries as $ce)
                            <div>
                                {{ \Carbon\Carbon::parse($ce->created_at)->format('d M Y') }} — {{ \App\Services\Fees\FeeCredit::LABELS[$ce->entry_type] ?? $ce->entry_type }}
                                <span class="font-mono {{ $ce->amount > 0 ? 'text-success' : 'text-danger' }}">{{ $ce->amount > 0 ? '+' : '−' }}₹{{ number_format(abs($ce->amount), 2) }}</span>
                                @if($ce->batch)<span class="font-mono">{{ $ce->batch }}</span>@endif
                                @can('fees.void')
                                @if($ce->entry_type === 'applied' && $creditEntries->where('batch', $ce->batch)->where('entry_type', 'applied_reversed')->isEmpty() && $creditEntries->where('batch', $ce->batch)->first()->id === $ce->id)
                                    <form action="{{ route('fees.credit.reverse') }}" method="POST" class="d-inline" onsubmit="return confirm('Undo this use of credit? Those fees become unpaid again.')">@csrf<input type="hidden" name="batch" value="{{ $ce->batch }}"><button class="btn btn-link btn-xs p-0 ml-1">Undo</button></form>
                                @endif
                                @endcan
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </details>

        {{-- FEES: what is owed, open groups first --}}
        <section class="pos-dues" id="pos-dues" aria-label="Fees">
        <div class="pos-dues-head d-flex justify-content-between align-items-center">
            <h3 class="pos-dues-title">Fees
                <span class="pos-dues-count">{{ $openItems }} to pay · {{ $settledItems }} settled</span>
            </h3>
            <div class="group-controls-bar">
                <button type="button" class="btn btn-xs btn-outline-secondary js-expand-all px-2.5 py-1" id="expand-all-groups" onclick="expandAllGroups()">
                    <i class="fas fa-expand-alt mr-1"></i> Expand all
                </button>
                <button type="button" class="btn btn-xs btn-outline-secondary js-collapse-all px-2.5 py-1" id="collapse-all-groups" onclick="collapseAllGroups()">
                    <i class="fas fa-compress-alt mr-1"></i> Collapse all
                </button>
            </div>
        </div>

        {{-- 3. COLLAPSIBLE FEE GROUPS --}}
        <div class="fee-groups-container pos-fee-groups">
            @php
                $groupIdx = 0;
                $today = \Carbon\Carbon::today();
                $mayWaive = \Illuminate\Support\Facades\Gate::allows('fees.concession');
                $mayRemove = \Illuminate\Support\Facades\Gate::allows('fees.configure');
                $statusLabels = ['waived' => 'Waived', 'carried' => 'Moved to arrears', 'written_off' => 'Written off'];
            @endphp
            @forelse($groupedAllocations as $groupName => $items)
                @php
                    $owes = fn ($a) => $a->balance > 0 || (float) ($fineDue[$a->id] ?? 0) > 0;
                    $toPay = $items->filter($owes)->count();
                    $isSettled = $toPay === 0;
                    $clearedCount = $items->filter(fn ($a) => $a->isAdjustedAway())->count();
                    $groupDue = $items->sum(fn ($a) => $a->balance + (float) ($fineDue[$a->id] ?? 0));
                    $headerClass = $isSettled ? 'group-fully-paid' : 'group-has-due';
                    $groupIdx++;
                @endphp
                <div class="fee-group-wrapper">
                    {{-- Header Bar --}}
                    <div class="fee-group-header {{ $headerClass }} {{ $isSettled ? '' : 'expanded' }} d-flex justify-content-between align-items-center"
                         id="feeGroupHeader{{ $groupIdx }}"
                         onclick="toggleFeeGroupBody({{ $groupIdx }})">
                        <div class="d-flex align-items-center flex-wrap">
                            <i class="fas fa-chevron-right group-chevron mr-2" id="chevron{{ $groupIdx }}" style="transform: rotate({{ $isSettled ? 0 : 90 }}deg);"></i>
                            @if($isSettled)
                                <i class="fas fa-check-circle text-success mr-2"></i>
                            @else
                                <i class="fas fa-exclamation-circle text-danger mr-2"></i>
                            @endif
                            <span class="group-title">{{ $groupName }}</span>
                            @if($isSettled)
                                <span class="badge badge-success ml-2 font-weight-bold px-2.5 py-1">
                                    <i class="fas fa-check mr-1"></i> SETTLED ({{ $items->count() }})
                                </span>
                            @else
                                <span class="badge badge-danger ml-2 font-weight-bold px-2.5 py-1">{{ $toPay }} to pay</span>
                            @endif
                            @if($clearedCount > 0)
                                <span class="badge badge-secondary ml-2 font-weight-semibold" title="Cleared by a discount, waiver, carry forward or write-off">{{ $clearedCount }} cleared</span>
                            @endif
                        </div>
                        <div class="d-flex align-items-center">
                            @if(!$isSettled)
                                <span class="group-due font-mono" title="Still to pay in this group, late fine included">₹{{ number_format($groupDue, 2) }} due</span>
                                @can('fees.concession')
                                <button type="button" class="btn btn-sm btn-outline-info apply-discount-btn font-weight-bold shadow-2xs px-3 py-1 ml-3"
                                        onclick="event.stopPropagation(); openDiscountModal('{{ e($groupName) }}', {{ $items->first()->id }}, {{ $groupIdx }})">
                                    <i class="fas fa-percent mr-1"></i> Apply Discount
                                </button>
                                @endcan
                            @endif
                        </div>
                    </div>

                    {{-- Group Table Body --}}
                    <div class="fee-group-body" id="feeGroupBody{{ $groupIdx }}" @if($isSettled) style="display: none;" @endif>
                        <div class="table-responsive">
                            <table class="table fee-table mb-0">
                                <thead>
                                    <tr>
                                        <th class="col-check text-center">
                                            @if(!$isSettled)
                                                <input type="checkbox" class="check-all" onchange="toggleGroupCheckboxes(this, {{ $groupIdx }})" title="Select all in this group" aria-label="Select all fees in {{ $groupName }}">
                                            @endif
                                        </th>
                                        <th>Fee</th>
                                        <th>Due</th>
                                        <th class="text-right">Amount</th>
                                        <th class="text-right">Paid</th>
                                        <th class="text-right">Balance</th>
                                        <th class="col-menu"><span class="sr-only">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($items as $alloc)
                                        @php
                                            $name = $alloc->feeMaster?->feeType?->name ?? 'Fee';
                                            $gross = $alloc->gross_amount;
                                            $paidForThis = (float) $alloc->paid_amount;
                                            $discAmt = (float) ($alloc->discount_amount ?? 0);
                                            $bal = $alloc->balance;
                                            $rowFine = (float) ($fineDue[$alloc->id] ?? 0);
                                            $rowOwes = $bal > 0 || $rowFine > 0;
                                            $dueDate = $alloc->feeMaster?->due_date ? \Carbon\Carbon::parse($alloc->feeMaster->due_date)->startOfDay() : null;
                                            $days = $dueDate ? $today->diffInDays($dueDate, false) : null;   // negative = late
                                            $cleared = $statusLabels[$alloc->status] ?? null;
                                            if ($cleared) { $pill = 'cleared'; $pillText = $cleared; $edge = 'cleared'; }
                                            elseif ($rowOwes && $bal <= 0) { $pill = 'unpaid'; $pillText = 'Fine due'; $edge = 'late'; }
                                            elseif ($alloc->status === 'partial') { $pill = 'partial'; $pillText = 'Partial'; $edge = ($days !== null && $days < 0) ? 'late' : 'partial'; }
                                            elseif ($rowOwes) { $pill = 'unpaid'; $pillText = 'Unpaid'; $edge = ($days !== null && $days < 0) ? 'late' : 'open'; }
                                            else { $pill = 'paid'; $pillText = 'Paid'; $edge = 'paid'; }
                                            $canRemove = $mayRemove && $paidForThis == 0 && (float) $alloc->fine_paid == 0 && (float) $alloc->fine_waived == 0 && $alloc->payments->isEmpty();
                                            $canWaive = $mayWaive && $rowFine > 0;
                                        @endphp
                                        <tr class="fee-row edge-{{ $edge }}">
                                            <td class="col-check text-center">
                                                @if($rowOwes)
                                                    <input type="checkbox" class="fee-item-checkbox group-item-{{ $groupIdx }}"
                                                           data-item-id="{{ $alloc->id }}"
                                                           data-fee-name="{{ $name }}"
                                                           data-due-amount="{{ $bal }}"
                                                           data-fine="{{ $rowFine }}"
                                                           data-due-date="{{ $dueDate?->toDateString() ?? '9999-12-31' }}"
                                                           aria-label="Select {{ $name }}"
                                                           onchange="updateCollectButtonState()">
                                                @endif
                                            </td>
                                            <td class="fee-name-cell">
                                                <div class="fee-name">{{ $name }}</div>
                                                <div class="fee-sub">
                                                    <span class="status-pill status-{{ $pill }}">{{ $pillText }}</span>
                                                    @if($alloc->needs_review)
                                                        <span class="review-chip" title="Marked paid by the old system without a matching payment record. Check against the receipt book.">Review</span>
                                                    @endif
                                                    @if($alloc->payments->count() > 0)
                                                        <button type="button" class="receipts-link" onclick="event.stopPropagation(); toggleDepositRows('{{ $alloc->id }}')" title="Show the receipts for this fee">
                                                            {{ $alloc->payments->count() }} {{ $alloc->payments->count() === 1 ? 'receipt' : 'receipts' }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                            <td data-label="Due" class="fee-due">
                                                <span class="fee-due-date">{{ $dueDate ? $dueDate->format('d M Y') : 'No due date' }}</span>
                                                @if($rowOwes && $days !== null)
                                                    @if($days < 0)
                                                        <span class="due-chip late">{{ abs($days) }} {{ abs($days) === 1 ? 'day' : 'days' }} late</span>
                                                    @elseif($days === 0)
                                                        <span class="due-chip soon">due today</span>
                                                    @elseif($days <= 7)
                                                        <span class="due-chip soon">in {{ $days }} {{ $days === 1 ? 'day' : 'days' }}</span>
                                                    @endif
                                                @endif
                                            </td>
                                            <td data-label="Amount" class="text-right font-mono">
                                                ₹{{ number_format($gross, 2) }}
                                                @if($discAmt > 0)<small class="cell-sub">− ₹{{ number_format($discAmt, 2) }} concession</small>@endif
                                            </td>
                                            <td data-label="Paid" class="text-right font-mono {{ $paidForThis > 0 ? 'text-success' : 'text-muted' }}">₹{{ number_format($paidForThis, 2) }}</td>
                                            <td data-label="Balance" class="text-right font-mono fee-balance {{ $rowOwes ? '' : 'is-zero' }}">
                                                ₹{{ number_format($bal + $rowFine, 2) }}
                                                @if($rowFine > 0)<small class="cell-sub text-danger">incl. ₹{{ number_format($rowFine, 2) }} late fine</small>@endif
                                            </td>
                                            <td class="col-menu">
                                                @if($canWaive || $canRemove)
                                                    <details class="row-menu">
                                                        <summary aria-label="More actions for {{ $name }}" title="More actions"><i class="fas fa-ellipsis-v"></i></summary>
                                                        <div class="row-menu-list" role="menu">
                                                            @if($canWaive)
                                                                <button type="button" role="menuitem" onclick="openWaiveModal({{ $alloc->id }}, @js($name), {{ $rowFine }})"><i class="fas fa-hand-holding-heart text-warning mr-2"></i>Waive late fine</button>
                                                            @endif
                                                            @if($canRemove)
                                                                <button type="button" role="menuitem" class="js-remove-item danger" data-action="{{ route('fees.items.remove', $alloc->id) }}" data-name="{{ $name }}"><i class="fas fa-trash-alt mr-2"></i>Remove this fee</button>
                                                            @endif
                                                        </div>
                                                    </details>
                                                @endif
                                            </td>
                                        </tr>

                                        {{-- Receipts of this fee (hidden until "N receipts" is clicked) --}}
                                        @foreach($alloc->payments as $dep)
                                            <tr class="deposit-history-row deposit-history-{{ $alloc->id }}" style="display: none;">
                                                <td colspan="3" class="pl-4 text-muted">
                                                    <i class="fas fa-level-up-alt text-slate-500 mr-2" style="transform: rotate(90deg); display: inline-block;"></i>
                                                    <span class="font-mono text-primary font-weight-bold">Receipt {{ $dep->invoice_no }}</span>
                                                </td>
                                                <td colspan="2" class="text-muted small">
                                                    <i class="fas fa-money-bill-wave text-success mr-1"></i>
                                                    {{ $dep->payment_method }} on {{ $dep->payment_date ? \Carbon\Carbon::parse($dep->payment_date)->format('d M Y') : '—' }}
                                                </td>
                                                <td class="text-right font-mono font-weight-bold text-success">−₹{{ number_format((float) $dep->pivot->amount, 2) }}</td>
                                                <td class="text-right">
                                                    <a class="btn btn-xs btn-secondary px-2.5 py-1 rounded shadow-2xs" href="{{ route('fees.receipt', $dep->id) }}" target="_blank" title="Print receipt" aria-label="Print receipt {{ $dep->invoice_no }}">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @empty
                <div class="card p-5 text-center text-muted rounded-xl">
                    <p class="mb-0">No active fee groups or allocations assigned to this student.</p>
                </div>
            @endforelse
        </div>

        @can('fees.collect')
        <div class="pos-paybar" id="pos-paybar" role="region" aria-label="Take payment">
            <div class="pos-paybar-sum" aria-live="polite">
                <span id="paybar-count">No fees ticked</span>
                <strong id="paybar-total" class="font-mono">₹0.00</strong>
            </div>
            <div class="pos-paybar-actions">
                <button type="button" class="btn btn-link btn-sm" onclick="openFifoLumpSumModal()" title="Pay an amount; it is spread over the oldest unpaid fees first">Pay a lump sum…</button>
                <button type="button" class="btn btn-outline-primary font-weight-bold px-3 py-2" id="pay-all-btn" onclick="payAllDue()" {{ $openItems > 0 ? '' : 'disabled' }}>
                    <i class="fas fa-layer-group mr-1"></i> Pay all due ₹{{ number_format($dueNow, 2) }}
                </button>
                <button type="button" class="btn btn-primary font-weight-bold px-4 py-2" id="collect-selected-btn" data-toggle="modal" data-target="#collectFeeModal" onclick="prepareCollectModal()" disabled>
                    <i class="fas fa-check-double mr-1"></i> Pay selected
                </button>
            </div>
        </div>
        @endcan
        </section>

        {{-- PAYMENT HISTORY --}}
        <div class="tpl-card no-hover pos-history-card shadow-sm">
            <div class="tpl-card-head d-flex align-items-center justify-content-between">
                <h5 class="tpl-card-title">
                    <i class="fas fa-history text-secondary mr-2"></i> Payment history
                </h5>
                <span class="badge badge-light border text-muted px-2.5 py-1 font-weight-bold font-mono">
                    {{ $paymentHistory->count() }} Payments Recorded
                </span>
            </div>
            <div class="tpl-card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 text-dark">
                        <thead class="bg-light text-muted small">
                            <tr>
                                <th style="padding: 12px 18px;">Receipt No</th>
                                <th style="padding: 12px 18px;">Payment Date</th>
                                <th style="padding: 12px 18px;">Amount Paid</th>
                                <th style="padding: 12px 18px;">Payment Mode</th>
                                <th style="padding: 12px 18px;">Fee Group</th>
                                <th style="padding: 12px 18px;" class="text-right pr-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($paymentHistory as $pay)
                                <tr class="{{ $pay->isVoided() ? 'text-muted' : '' }}" @if($pay->isVoided()) style="text-decoration: line-through; opacity: .65;" @endif>
                                    <td style="padding: 13px 18px;" class="font-weight-bold text-primary font-mono">
                                        {{ $pay->invoice_no }}
                                        @if($pay->isVoided())
                                            <span class="badge badge-danger ml-1" style="text-decoration: none;" title="{{ \App\Models\FeePayment::VOID_REASONS[$pay->void_reason] ?? $pay->void_reason }}{{ $pay->void_note ? ': ' . $pay->void_note : '' }} — {{ $pay->voidedBy?->name ?? 'unknown' }}, {{ $pay->voided_at?->format('d M Y H:i') }}">VOID</span>
                                        @endif
                                    </td>
                                    <td style="padding: 13px 18px;">{{ $pay->payment_date ? \Carbon\Carbon::parse($pay->payment_date)->format('d M Y') : '—' }}</td>
                                    <td style="padding: 13px 18px;" class="font-weight-bold text-success font-mono">₹{{ number_format($pay->amount_paid, 2) }}</td>
                                    <td style="padding: 13px 18px;">
                                        <span class="badge badge-light border font-weight-bold px-2 py-1">{{ $pay->payment_method }}</span>
                                    </td>
                                    <td style="padding: 13px 18px;">{{ $pay->fee_group_names ?? '—' }}</td>
                                    <td style="padding: 13px 18px;" class="text-right pr-4">
                                        <a href="{{ route('fees.receipt', $pay->id) }}" target="_blank" class="btn btn-xs btn-secondary px-2.5 py-1 rounded shadow-2xs">
                                            <i class="fas fa-print mr-1"></i> Print
                                        </a>
                                        @unless($pay->isVoided())
                                        @can('fees.void')
                                        <button type="button" class="btn btn-xs btn-danger ml-1 px-2.5 py-1 rounded shadow-2xs js-revert-deposit"
                                                data-action="{{ route('fees.revert-payment', $pay->id) }}"
                                                data-receipt="{{ $pay->invoice_no }}"
                                                data-amount="₹{{ number_format($pay->amount_paid, 2) }}"
                                                title="Revert Payment">
                                            <i class="fas fa-trash-restore mr-1"></i> Revert
                                        </button>
                                        @endcan
                                        @endunless
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-inbox fa-2x mb-2 d-block text-slate-400"></i>
                                        No past payment receipts found for this student.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif($filteredStudents->count() > 0)
        {{-- FILTERED STUDENT DUE LIST TABLE (When filtering by Class / Section without direct student) --}}
        <div class="tpl-card no-hover pos-filtered-list-card">
            <div class="tpl-card-head d-flex justify-content-between align-items-center">
                <h5 class="tpl-card-title">
                    <i class="fas fa-users text-primary mr-2"></i> Students{{ $found['scope'] ? ' in ' . $found['scope'] : '' }} ({{ method_exists($filteredStudents, 'total') ? $filteredStudents->total() : $filteredStudents->count() }} found)
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light text-muted small">
                        <tr>
                            <th style="padding: 12px 18px;">Admission No</th>
                            <th style="padding: 12px 18px;">Student Name</th>
                            <th style="padding: 12px 18px;">Class (Section)</th>
                            <th style="padding: 12px 18px;">Total Due Amount</th>
                            <th style="padding: 12px 18px;" class="text-right pr-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($filteredStudents as $fst)
                            @php
                                $due = $fst->feeAllocations->sum(fn ($a) => $a->balance);
                            @endphp
                            <tr>
                                <td style="padding: 13px 18px;" class="font-mono font-weight-bold text-primary">{{ $fst->admission_no }}</td>
                                <td style="padding: 13px 18px;" class="font-weight-bold">{{ $fst->first_name }} {{ $fst->last_name }}</td>
                                <td style="padding: 13px 18px;">{{ $fst->latestEnrollment?->schoolClass?->name ?? '—' }}{{ $fst->latestEnrollment?->section ? ' (' . $fst->latestEnrollment->section->name . ')' : '' }}</td>
                                <td style="padding: 13px 18px;" class="font-weight-bold font-mono {{ $due > 0.004 ? 'text-danger' : 'text-success' }}">{{ $due > 0.004 ? '₹' . number_format($due, 2) : 'No dues' }}</td>
                                <td style="padding: 13px 18px;" class="text-right pr-4">
                                    <a href="{{ route('fees.collect', ['admission_no' => $fst->admission_no]) }}" class="btn btn-sm tpl-btn-primary font-weight-bold px-3 py-1.5 shadow-xs">
                                        <i class="fas fa-cash-register mr-1"></i> Collect Fees
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if(method_exists($filteredStudents, 'hasPages') && $filteredStudents->hasPages())
                <div class="px-4 py-3 border-top small" id="student-list-pages">{{ $filteredStudents->links() }}</div>
            @endif
        </div>
    @else
        {{-- EMPTY STATE PROMPT --}}
        <div class="card p-5 text-center border-0 shadow-sm pos-empty-state-card" style="border-radius: 14px; background: #ffffff;">
            <div class="mx-auto mb-3" style="width: 70px; height: 70px; border-radius: 50%; background: #ecfdf5; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15);">
                <i class="fas fa-cash-register text-success" style="font-size: 2rem;"></i>
            </div>
            @if(in_array($found['state'] ?? 'prompt', ['empty', 'outside'], true))
                <h4 class="font-weight-bold text-dark mb-1" id="finder-message-title">{{ ($found['state'] ?? '') === 'outside' ? 'This student is not in the chosen class' : 'No student found' }}</h4>
                <p class="text-muted small mx-auto mb-3" id="finder-message">{{ $found['message'] }}</p>
                <div class="d-flex justify-content-center">
                    <a href="{{ route('fees.collect') }}" class="btn btn-sm btn-outline-primary px-4 py-2 font-weight-bold shadow-xs" style="border-radius: 20px;">Clear filters</a>
                </div>
            @else
                <h4 class="font-weight-bold text-dark mb-1">Search or Select Student to Begin Fee Billing</h4>
                <p class="text-muted small max-w-md mx-auto mb-0">
                    Type an admission number or name, or choose a class (and section) above to list its students.
                </p>
            @endif
        </div>
    @endif
</div>

{{-- ========================================================================= --}}
{{-- 🔥 MODALS IMPLEMENTATION (Exact match to demo)                            --}}
{{-- ========================================================================= --}}

@include('fees.partials.collect_modals')

<script>
    window.COLLECT = {
        upiVpa: @json(config('fees.upi.vpa')),
        upiName: @json(config('fees.upi.payee_name') ?: ($school->name ?? 'School')),
        fineQuoteUrl: @json(route('fees.fine-quote')),
        sectionsUrl: @json(url('/school/get-sections')),
        collectUrl: @json(route('fees.collect')),
        suggestUrl: @json(route('fees.student-suggestions')),
        waterfall: @json(config('fees.waterfall')),
        creditLabel: @json('fee credit')
    };
</script>
<script src="{{ asset('js/collect-fees.js') }}?v={{ @filemtime(public_path('js/collect-fees.js')) }}"></script>
@endsection
