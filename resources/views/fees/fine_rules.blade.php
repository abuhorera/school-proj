@extends('layouts.app')

@section('title', 'Late Fine Rules')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #be123c 0%, #e11d48 100%); color: #ffffff;">
                <i class="fa-solid fa-clock" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Late Fines</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Late Fine Rules</h1>
                <p class="text-xs text-slate-600 mt-0.5">
                    Fines are worked out live whenever a fee is shown or paid, from the rules below.
                    For each fee the most specific rules win: rules for its <strong>fee head</strong>, else for its <strong>fee group</strong>, else the <strong>whole-school</strong> rules.
                    Several rules at the same level are {{ $fineCombine === 'max' ? 'not added — the highest one is charged' : 'added together' }}.
                    A fee item with its own fine amount in the fee group uses that one-time fine instead.
                    @unless(config('fees.late_fines_enabled'))<strong class="text-rose-700">Late fines are switched off for this school (FEE_LATE_FINES).</strong>@endunless
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @can('fees.configure')
        <form id="ruleForm" method="POST" action="{{ old('editing_url') ?: route('fees.fine-rules.store') }}" data-store="{{ route('fees.fine-rules.store') }}" class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 space-y-3 text-xs h-max">
            @csrf
            <input type="hidden" name="editing_url" id="r_editing_url" value="{{ old('editing_url') }}">
            <div class="flex items-center justify-between">
                <h3 id="ruleFormTitle" class="font-bold text-sm text-slate-800"><i class="fa-solid fa-plus text-rose-600 mr-1"></i> {{ old('editing_url') ? 'Edit fine rule' : 'Add fine rule' }}</h3>
                <button type="button" id="ruleFormReset" class="{{ old('editing_url') ? '' : 'hidden' }} text-slate-500 underline">Cancel edit</button>
            </div>
            <div>
                <label for="r_name" class="block font-bold text-slate-700 mb-1">Name *</label>
                <input id="r_name" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="e.g. Tuition late fine" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="r_type" class="block font-bold text-slate-700 mb-1">How *</label>
                    <select id="r_type" name="fine_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                        @foreach(\App\Models\FeeFineRule::TYPES as $k => $v)
                            <option value="{{ $k }}" @selected(old('fine_type') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="r_amount" class="block font-bold text-slate-700 mb-1"><span id="r_amount_label">Amount</span> *</label>
                    <input id="r_amount" name="amount" type="number" step="0.01" min="0.01" value="{{ old('amount') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label for="r_grace" class="block font-bold text-slate-700 mb-1">Grace days *</label>
                    <input id="r_grace" name="grace_days" type="number" min="0" max="365" value="{{ old('grace_days', 0) }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
                <div>
                    <label for="r_max" class="block font-bold text-slate-700 mb-1">Cap per fee item ₹</label>
                    <input id="r_max" name="max_amount" type="number" step="0.01" min="0.01" value="{{ old('max_amount') }}" placeholder="No cap" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                </div>
            </div>
            <div>
                <label for="r_scope" class="block font-bold text-slate-700 mb-1">Applies to *</label>
                <select id="r_scope" name="scope" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                    <option value="school" @selected(old('scope', 'school') === 'school')>Whole school</option>
                    <option value="group" @selected(old('scope') === 'group')>One fee group</option>
                    <option value="head" @selected(old('scope') === 'head')>One fee head</option>
                </select>
            </div>
            <div id="r_group_wrap" class="hidden">
                <label for="r_group" class="block font-bold text-slate-700 mb-1">Fee group</label>
                <select id="r_group" name="fee_group_id" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                    <option value="">Choose…</option>
                    @foreach($groups as $g)<option value="{{ $g->id }}" @selected(old('fee_group_id') == $g->id)>{{ $g->name }}</option>@endforeach
                </select>
            </div>
            <div id="r_head_wrap" class="hidden">
                <label for="r_head" class="block font-bold text-slate-700 mb-1">Fee head</label>
                <select id="r_head" name="fee_head_id" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">
                    <option value="">Choose…</option>
                    @foreach($heads as $h)<option value="{{ $h->id }}" @selected(old('fee_head_id') == $h->id)>{{ $h->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="r_desc" class="block font-bold text-slate-700 mb-1">Note</label>
                <textarea id="r_desc" name="description" rows="2" maxlength="500" class="w-full border border-slate-300 rounded-lg px-2.5 py-2">{{ old('description') }}</textarea>
            </div>
            <button id="ruleFormSubmit" class="bg-rose-600 hover:bg-rose-700 text-white font-bold px-4 py-2 rounded-lg w-full">Add fine rule</button>
            <p class="text-[11px] text-slate-500">Rule changes affect fines not yet paid. Fines already on receipts never change.</p>
        </form>
        @endcan

        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden lg:col-span-2 h-max">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200">
                <h3 class="font-bold text-sm text-slate-800">Fine rules ({{ $rules->count() }})</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Rule</th>
                            <th class="py-3 px-4">How it works</th>
                            <th class="py-3 px-4">Applies to</th>
                            @can('fees.configure')<th class="py-3 px-4 text-right">Actions</th>@endcan
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($rules as $r)
                        <tr class="{{ $r->is_active ? '' : 'opacity-60' }} align-top">
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-800 flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full {{ $r->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                    {{ $r->name }} @unless($r->is_active)<span class="text-[10px] bg-slate-200 text-slate-600 px-1.5 rounded">Off</span>@endunless
                                </div>
                                @if($r->description)<div class="text-slate-500 mt-0.5">{{ $r->description }}</div>@endif
                            </td>
                            <td class="py-3 px-4 text-slate-600">{{ $r->summary }}</td>
                            <td class="py-3 px-4"><span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded text-[10px]">{{ $r->scope_label }}</span></td>
                            @can('fees.configure')
                            <td class="py-3 px-4 text-right whitespace-nowrap">
                                <button type="button" class="js-edit-rule text-blue-600 hover:text-blue-800 font-semibold mr-2"
                                    data-rule="{{ json_encode(['name' => $r->name, 'type' => $r->fine_type, 'amount' => (float) $r->amount, 'grace' => (int) $r->grace_days, 'max' => $r->max_amount !== null ? (float) $r->max_amount : null, 'scope' => $r->fee_head_id ? 'head' : ($r->fee_group_id ? 'group' : 'school'), 'group' => $r->fee_group_id, 'head' => $r->fee_head_id, 'description' => $r->description, 'url' => route('fees.fine-rules.update', $r->id)]) }}">Edit</button>
                                <form method="POST" action="{{ route('fees.fine-rules.toggle', $r->id) }}" class="inline">
                                    @csrf
                                    <button class="{{ $r->is_active ? 'text-slate-500 hover:text-slate-800' : 'text-emerald-600 hover:text-emerald-800' }} font-medium mr-2">{{ $r->is_active ? 'Turn off' : 'Turn on' }}</button>
                                </form>
                                <form method="POST" action="{{ route('fees.fine-rules.delete', $r->id) }}" class="inline" onsubmit="return confirm('Delete this fine rule? Fines already paid are not affected.')">
                                    @csrf
                                    <button class="text-rose-600 hover:text-rose-800 font-medium">Delete</button>
                                </form>
                            </td>
                            @endcan
                        </tr>
                        @empty
                        <tr><td colspan="4" class="py-6 px-4 text-center text-slate-500">No fine rules — overdue fees only get the one-time fine set on their fee group, if any.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800">Late fine due today, by fee group</h3>
            <span class="text-xs text-slate-500">Waive a fine per student on Collect Fees. Waiving for a whole group at once is not available.</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Fee Group</th>
                        <th class="py-3 px-4">Earliest Due</th>
                        <th class="py-3 px-4 text-right">Late Fine Due</th>
                        <th class="py-3 px-4 text-right">Students With a Fine</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($groups as $idx => $g)
                    @php $st = $groupStats[$g->id] ?? ['due_date' => null, 'fine' => 0, 'students' => 0]; @endphp
                    <tr>
                        <td class="py-3 px-4 font-semibold text-slate-400">{{ $idx + 1 }}</td>
                        <td class="py-3 px-4 font-bold text-slate-800">{{ $g->name }}</td>
                        <td class="py-3 px-4 text-slate-600 font-mono">{{ $st['due_date'] ? \Carbon\Carbon::parse($st['due_date'])->format('d M Y') : '—' }}</td>
                        <td class="py-3 px-4 text-right font-bold {{ $st['fine'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">₹{{ number_format($st['fine'], 2) }}</td>
                        <td class="py-3 px-4 text-right">
                            @if($st['students'] > 0)
                                <a href="{{ route('fees.due', ['fee_group_id' => $g->id]) }}" class="bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[10px]">{{ $st['students'] }} {{ \Illuminate\Support\Str::plural('student', $st['students']) }}</a>
                            @else
                                <span class="text-slate-400 text-[10px]">None</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('ruleForm');
    if (!form) return;
    var $ = function (id) { return document.getElementById(id); };
    var syncScope = function () {
        $('r_group_wrap').classList.toggle('hidden', $('r_scope').value !== 'group');
        $('r_head_wrap').classList.toggle('hidden', $('r_scope').value !== 'head');
    };
    var syncType = function () {
        $('r_amount_label').textContent = { Daily: '₹ per day', Fixed: '₹ once', Percentage: '% of unpaid' }[$('r_type').value] || 'Amount';
    };
    $('r_scope').addEventListener('change', syncScope);
    $('r_type').addEventListener('change', syncType);
    syncScope(); syncType();

    var title = $('ruleFormTitle'), submit = $('ruleFormSubmit'), reset = $('ruleFormReset');
    document.querySelectorAll('.js-edit-rule').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var r = JSON.parse(btn.getAttribute('data-rule'));
            form.action = r.url;
            $('r_editing_url').value = r.url;
            $('r_name').value = r.name; $('r_type').value = r.type; $('r_amount').value = r.amount;
            $('r_grace').value = r.grace; $('r_max').value = r.max === null ? '' : r.max;
            $('r_scope').value = r.scope; $('r_group').value = r.group || ''; $('r_head').value = r.head || '';
            $('r_desc').value = r.description || '';
            syncScope(); syncType();
            title.innerHTML = '<i class="fa-solid fa-pen text-rose-600 mr-1"></i> Edit rule';
            submit.textContent = 'Save changes';
            reset.classList.remove('hidden');
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
    reset.addEventListener('click', function () {
        form.reset();
        form.action = form.getAttribute('data-store');
        $('r_editing_url').value = '';
        title.innerHTML = '<i class="fa-solid fa-plus text-rose-600 mr-1"></i> Add fine rule';
        submit.textContent = 'Add fine rule';
        reset.classList.add('hidden');
        syncScope(); syncType();
    });
})();
</script>
@endpush
