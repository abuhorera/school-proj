@extends('layouts.app')

@section('title', 'Discounts & Concessions')

@section('content')
@php
    $statusBadge = [
        'approved' => 'bg-emerald-100 text-emerald-800',
        'rejected' => 'bg-rose-100 text-rose-800',
        'cancelled' => 'bg-slate-100 text-slate-600',
        'pending' => 'bg-amber-100 text-amber-800',
    ];
@endphp
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-purple-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%); color: #ffffff;">
                <i class="fa-solid fa-tag" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-purple-700 uppercase tracking-wider">Waivers, Concessions &amp; Scholarships</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Discounts &amp; Concessions</h1>
                <p class="text-xs text-slate-600 mt-0.5">Discount types are given to a student on <a href="{{ route('fees.collect') }}" class="underline font-semibold text-purple-700">Collect Fees</a>. Types marked "needs approval" — and any concession above the school's limit — wait for an approver, who cannot be the person who asked.</p>
            </div>
        </div>
    </div>

    {{-- Pending requests --}}
    <div id="pending" class="bg-white rounded-xl shadow-sm border {{ $pending->isNotEmpty() ? 'border-amber-300' : 'border-slate-200' }} overflow-hidden">
        <div class="px-5 py-3.5 {{ $pending->isNotEmpty() ? 'bg-amber-50' : 'bg-slate-50' }} border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800"><i class="fa-solid fa-hourglass-half text-amber-600 mr-1"></i> Waiting for approval ({{ $pending->count() }})</h3>
            @unless($canApprove)<span class="text-xs text-slate-500">Only an approver can decide these.</span>@endunless
        </div>
        @if($pending->isEmpty())
            <p class="px-5 py-4 text-xs text-slate-500">No concession requests are waiting.</p>
        @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Asked</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">Discount</th>
                        <th class="py-3 px-4 text-right">Concession</th>
                        <th class="py-3 px-4">Reason</th>
                        <th class="py-3 px-4">Asked by</th>
                        <th class="py-3 px-4 text-right">Decision</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pending as $r)
                    <tr class="align-top">
                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $r->created_at?->format('d M Y H:i') }}</td>
                        <td class="py-3 px-4">
                            @if($r->student)
                                <a href="{{ route('fees.collect', ['admission_no' => $r->student->admission_no]) }}" class="font-bold text-slate-800 underline">{{ $r->student->first_name }} {{ $r->student->last_name }}</a>
                                <div class="text-slate-400 font-mono">{{ $r->student->admission_no }}</div>
                            @else — @endif
                        </td>
                        <td class="py-3 px-4 font-semibold">{{ $r->discount?->label ?? '—' }}<div class="text-slate-400">{{ count((array) $r->allocation_ids) }} fee item(s)</div></td>
                        <td class="py-3 px-4 text-right font-extrabold text-purple-700">₹{{ number_format((float) $r->amount, 2) }}</td>
                        <td class="py-3 px-4 text-slate-600 max-w-xs">{{ $r->reason }}</td>
                        <td class="py-3 px-4 text-slate-600">{{ $r->requester?->name ?? '—' }}</td>
                        <td class="py-3 px-4">
                            <div class="flex flex-col items-end gap-2">
                            @if($canApprove && (int) $r->requested_by !== (int) auth()->id())
                                <form method="POST" action="{{ route('fees.concessions.approve', $r->id) }}" class="flex gap-1">
                                    @csrf
                                    <input name="decision_note" maxlength="500" placeholder="Note (optional)" class="border border-slate-300 rounded px-2 py-1 w-40">
                                    <button class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-3 py-1 rounded">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('fees.concessions.reject', $r->id) }}" class="flex gap-1">
                                    @csrf
                                    <input name="decision_note" required minlength="3" maxlength="500" placeholder="Why rejected *" class="border border-slate-300 rounded px-2 py-1 w-40">
                                    <button class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-3 py-1 rounded">Reject</button>
                                </form>
                            @elseif($canApprove)
                                <span class="text-slate-500">Your request — another approver decides.</span>
                            @endif
                            @if((int) $r->requested_by === (int) auth()->id() || $canApprove)
                                <form method="POST" action="{{ route('fees.concessions.cancel', $r->id) }}" onsubmit="return confirm('Withdraw this concession request?')">
                                    @csrf
                                    <button class="text-slate-500 hover:text-slate-800 underline">Withdraw</button>
                                </form>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Add / edit discount type --}}
        @can('fees.configure')
        <form id="discountForm" method="POST" action="{{ old('editing_url') ?: route('fees.discounts.store') }}" data-store="{{ route('fees.discounts.store') }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-3 text-xs h-max">
            @csrf
            <input type="hidden" name="editing_url" id="d_editing_url" value="{{ old('editing_url') }}">
            <div class="flex items-center justify-between">
                <h3 id="discountFormTitle" class="font-bold text-sm text-slate-800"><i class="fa-solid fa-plus text-purple-600 mr-1"></i> {{ old('editing_url') ? 'Edit discount type' : 'Add discount type' }}</h3>
                <button type="button" id="discountFormReset" class="{{ old('editing_url') ? '' : 'hidden' }} text-slate-500 underline">Cancel edit</button>
            </div>
            <div>
                <label for="d_name" class="block font-bold text-slate-700 mb-1">Name *</label>
                <input id="d_name" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Sibling Concession" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="d_code" class="block font-bold text-slate-700 mb-1">Code *</label>
                    <input id="d_code" name="code" value="{{ old('code') }}" required maxlength="30" placeholder="SIBLING" class="w-full border border-slate-300 rounded-lg px-2.5 py-2 font-mono uppercase">
                </div>
                <div>
                    <label for="d_type" class="block font-bold text-slate-700 mb-1">Type *</label>
                    <select id="d_type" name="type" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                        <option value="percentage" @selected(old('type') === 'percentage')>% of the fee</option>
                        <option value="fixed" @selected(old('type') === 'fixed')>Fixed ₹ per fee item</option>
                    </select>
                </div>
            </div>
            <div>
                <label for="d_amount" class="block font-bold text-slate-700 mb-1">Amount *</label>
                <input id="d_amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
            </div>
            <div>
                <label for="d_heads" class="block font-bold text-slate-700 mb-1">Applies to fee heads</label>
                <select id="d_heads" name="applies_to_head_ids[]" multiple size="{{ min(max($heads->count(), 3), 6) }}" class="w-full border border-slate-300 rounded-lg px-2.5 py-1">
                    @foreach($heads as $h)
                        <option value="{{ $h->id }}" @selected(in_array($h->id, (array) old('applies_to_head_ids', [])))>{{ $h->name }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-500 mt-1">None selected = every head. Ctrl/Cmd-click to pick several.</p>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="d_from" class="block font-bold text-slate-700 mb-1">Valid from</label>
                    <input id="d_from" name="valid_from" type="date" value="{{ old('valid_from') }}" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
                <div>
                    <label for="d_to" class="block font-bold text-slate-700 mb-1">Valid to</label>
                    <input id="d_to" name="valid_to" type="date" value="{{ old('valid_to') }}" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
            </div>
            <label class="flex items-start gap-2">
                <input id="d_approval" type="checkbox" name="needs_approval" value="1" @checked(old('needs_approval')) class="mt-0.5">
                <span><strong>Needs approval</strong> — staff who are not approvers can only request it.</span>
            </label>
            <div>
                <label for="d_desc" class="block font-bold text-slate-700 mb-1">Description</label>
                <textarea id="d_desc" name="description" rows="2" maxlength="500" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">{{ old('description') }}</textarea>
            </div>
            <button id="discountFormSubmit" class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-4 py-2 rounded-lg w-full">Add discount type</button>
            <p class="text-[11px] text-slate-500">Changing a type later does not change concessions already given.</p>
        </form>
        @endcan

        {{-- Discount types --}}
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden lg:col-span-2 h-max">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-sm text-slate-800">Discount types ({{ $discounts->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Name</th>
                            <th class="py-3 px-4 text-right">Amount</th>
                            <th class="py-3 px-4">Applies to</th>
                            <th class="py-3 px-4">Valid</th>
                            <th class="py-3 px-4">Approval</th>
                            @can('fees.configure')<th class="py-3 px-4 text-right">Actions</th>@endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($discounts as $d)
                        <tr class="{{ $d->is_active ? '' : 'opacity-60' }}">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-800">{{ $d->name }} @unless($d->is_active)<span class="text-[10px] bg-slate-200 text-slate-600 px-1.5 rounded">Off</span>@endunless</div>
                                <span class="font-mono text-purple-700 text-[10px]">{{ $d->code }}</span>
                                @if($d->description)<div class="text-slate-500">{{ $d->description }}</div>@endif
                            </td>
                            <td class="py-3 px-4 text-right font-extrabold text-slate-800 whitespace-nowrap">
                                {{ $d->type === 'percentage' ? rtrim(rtrim(number_format((float) $d->amount, 2), '0'), '.') . '%' : '₹' . number_format((float) $d->amount, 2) }}
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $d->scope_label }}</td>
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                @if(!$d->valid_from && !$d->valid_to) Always
                                @else {{ $d->valid_from?->format('d M Y') ?? '…' }} – {{ $d->valid_to?->format('d M Y') ?? '…' }}
                                    @if($d->is_active && !$d->isUsable())<div class="text-rose-600 font-semibold">Not valid today</div>@endif
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                @if($d->needs_approval)<span class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[10px]">Needs approval</span>
                                @else<span class="text-slate-500 text-[10px]">Direct</span>@endif
                            </td>
                            @can('fees.configure')
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <button type="button" class="js-edit-discount text-purple-600 hover:text-purple-800 font-semibold mr-2"
                                    data-discount="{{ json_encode(['id' => $d->id, 'name' => $d->name, 'code' => $d->code, 'type' => $d->type, 'amount' => (float) $d->amount, 'description' => $d->description, 'heads' => array_map('intval', (array) ($d->applies_to_head_ids ?? [])), 'from' => $d->valid_from?->format('Y-m-d'), 'to' => $d->valid_to?->format('Y-m-d'), 'approval' => (bool) $d->needs_approval, 'url' => route('fees.discounts.update', $d->id)]) }}">Edit</button>
                                <form method="POST" action="{{ route('fees.discounts.toggle', $d->id) }}" class="inline">
                                    @csrf
                                    <button class="{{ $d->is_active ? 'text-slate-500 hover:text-slate-800' : 'text-emerald-600 hover:text-emerald-800' }} font-medium">{{ $d->is_active ? 'Turn off' : 'Turn on' }}</button>
                                </form>
                            </td>
                            @endcan
                        </tr>
                        @empty
                        <tr><td colspan="6" class="py-6 px-4 text-center text-slate-500">No discount types yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Concession register --}}
    <div id="register" class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-col md:flex-row md:items-center md:justify-between gap-2">
            <div>
                <h3 class="font-bold text-sm text-slate-800">Concession register</h3>
                <p class="text-[11px] text-slate-500">Every concession given (directly or after approval) and every decision. Approved total: <strong>₹{{ number_format($registerTotal, 2) }}</strong>. Concessions given before this register existed are not listed.</p>
            </div>
            <form method="GET" action="{{ route('fees.discounts') }}#register" class="flex gap-2 text-xs">
                <select name="discount_id" class="border border-slate-300 rounded px-2 py-1">
                    <option value="">All discounts</option>
                    @foreach($discounts as $d)<option value="{{ $d->id }}" @selected(request('discount_id') == $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                <select name="status" class="border border-slate-300 rounded px-2 py-1">
                    <option value="">Any outcome</option>
                    @foreach(['approved' => 'Given', 'rejected' => 'Rejected', 'cancelled' => 'Withdrawn'] as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
                </select>
                <button class="bg-slate-800 text-white font-bold px-3 py-1 rounded">Filter</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Decided</th>
                        <th class="py-3 px-4">Student</th>
                        <th class="py-3 px-4">Discount</th>
                        <th class="py-3 px-4 text-right">Concession</th>
                        <th class="py-3 px-4">Outcome</th>
                        <th class="py-3 px-4">Asked by</th>
                        <th class="py-3 px-4">Decided by</th>
                        <th class="py-3 px-4">Reason / note</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($register as $r)
                    <tr class="align-top">
                        <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ $r->decided_at?->format('d M Y H:i') ?? '—' }}</td>
                        <td class="py-3 px-4">
                            @if($r->student)<span class="font-semibold text-slate-800">{{ $r->student->first_name }} {{ $r->student->last_name }}</span> <span class="text-slate-400 font-mono">{{ $r->student->admission_no }}</span>@else — @endif
                        </td>
                        <td class="py-3 px-4">{{ $r->discount?->name ?? '—' }}</td>
                        <td class="py-3 px-4 text-right font-bold {{ $r->status === 'approved' ? 'text-purple-700' : 'text-slate-400 line-through' }}">₹{{ number_format((float) $r->amount, 2) }}</td>
                        <td class="py-3 px-4"><span class="px-2 py-0.5 rounded font-bold text-[10px] {{ $statusBadge[$r->status] ?? '' }}">{{ ['approved' => 'Given', 'rejected' => 'Rejected', 'cancelled' => 'Withdrawn'][$r->status] ?? ucfirst($r->status) }}</span></td>
                        <td class="py-3 px-4 text-slate-600">{{ $r->requester?->name ?? '—' }}</td>
                        <td class="py-3 px-4 text-slate-600">{{ $r->decider?->name ?? '—' }}</td>
                        <td class="py-3 px-4 text-slate-600 max-w-xs">
                            @if($r->reason)<div>{{ $r->reason }}</div>@endif
                            @if($r->decision_note)<div class="text-slate-400">{{ $r->decision_note }}</div>@endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="py-6 px-4 text-center text-slate-500">Nothing in the register yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($register->hasPages())<div class="px-5 py-3 border-t border-slate-200">{{ $register->fragment('register')->links() }}</div>@endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('discountForm');
    if (!form) return;
    var title = document.getElementById('discountFormTitle');
    var submit = document.getElementById('discountFormSubmit');
    var reset = document.getElementById('discountFormReset');
    var $ = function (id) { return document.getElementById(id); };

    document.querySelectorAll('.js-edit-discount').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d = JSON.parse(btn.getAttribute('data-discount'));
            form.action = d.url;
            $('d_editing_url').value = d.url;
            $('d_name').value = d.name; $('d_code').value = d.code; $('d_type').value = d.type;
            $('d_amount').value = d.amount; $('d_desc').value = d.description || '';
            $('d_from').value = d.from || ''; $('d_to').value = d.to || '';
            $('d_approval').checked = d.approval;
            Array.from($('d_heads').options).forEach(function (o) { o.selected = d.heads.indexOf(parseInt(o.value, 10)) !== -1; });
            title.innerHTML = '<i class="fa-solid fa-pen text-purple-600 mr-1"></i> Edit ' + d.name.replace(/[<>&]/g, '');
            submit.textContent = 'Save changes';
            reset.classList.remove('hidden');
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
    reset.addEventListener('click', function () {
        form.reset();
        Array.from($('d_heads').options).forEach(function (o) { o.selected = false; });
        form.action = form.getAttribute('data-store');
        $('d_editing_url').value = '';
        title.innerHTML = '<i class="fa-solid fa-plus text-purple-600 mr-1"></i> Add discount type';
        submit.textContent = 'Add discount type';
        reset.classList.add('hidden');
    });
})();
</script>
@endpush
