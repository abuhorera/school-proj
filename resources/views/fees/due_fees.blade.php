@extends('layouts.app')

@section('title', 'Search Due Fees')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div class="flex items-center space-x-3">
            <div class="w-10 h-10 rounded-xl bg-rose-700 text-white flex items-center justify-center text-lg shadow-sm shrink-0" style="background: linear-gradient(135deg, #be123c 0%, #dc2626 100%); color: #ffffff;">
                <i class="fa-solid fa-file-invoice-dollar" style="color: #ffffff;"></i>
            </div>
            <div>
                <div class="text-[11px] font-bold text-rose-700 uppercase tracking-wider">Arrears &amp; Outstanding Ledger</div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Search Due Fees</h1>
                <p class="text-xs text-slate-600 mt-0.5">Filter unpaid student accounts by class, section, fee group or how late they are. Queue parent reminders and print statements.</p>
            </div>
        </div>
        <div class="flex items-center space-x-2">
            @can('fees.configure')
            <button type="submit" form="bulkReminderForm" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-xs px-3.5 py-2.5 rounded-lg shadow-sm transition flex items-center space-x-1.5 cursor-pointer" title="Queues a reminder for every ticked student. Nothing is sent until a WhatsApp provider is connected.">
                <i class="fa-brands fa-whatsapp text-sm"></i>
                <span>Queue Reminders for Ticked</span>
            </button>
            @endcan
            <a href="{{ route('fees.due-slips') }}" class="bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs px-3.5 py-2.5 rounded-lg shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-print"></i>
                <span>Generate Due Slips</span>
            </a>
        </div>
    </div>

    <form id="bulkReminderForm" method="POST" action="{{ route('fees.reminders') }}">@csrf</form>
    @if($errors->any())
        <div class="rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs px-4 py-2">{{ $errors->first() }}</div>
    @endif

    <!-- Ageing: how late is the money that is owed (whole filtered list) -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3 text-xs" id="ageing-summary">
        @foreach(\App\Services\Fees\DueService::BUCKETS as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['ageing' => $bucket === $key ? null : $key, 'page' => null]) }}"
               class="block bg-white rounded-xl border {{ $bucket === $key ? 'border-indigo-500 ring-1 ring-indigo-300' : 'border-slate-200' }} p-3 shadow-sm hover:border-indigo-300">
                <span class="text-[10px] uppercase font-bold text-slate-600">{{ $label }}</span>
                <span class="block text-base font-black {{ $key === 'current' ? 'text-slate-800' : 'text-red-700' }} font-mono">₹{{ number_format($ageing[$key] ?? 0, 2) }}</span>
            </a>
        @endforeach
    </div>

    <!-- Filter Form -->
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <form action="{{ route('fees.due') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-6 gap-4 text-xs">
            <input type="hidden" name="ageing" value="{{ $bucket }}">
            <div>
                <label class="block font-bold text-slate-600 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name or admission no" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Select Class</label>
                <select name="class_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All Classes</option>
                    @foreach($classes as $c)
                        <option value="{{ $c->id }}" {{ request('class_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Select Section</label>
                <select name="section_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All Sections</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" {{ request('section_id') == $sec->id ? 'selected' : '' }}>{{ $sec->schoolClass->name ?? '' }} – {{ $sec->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1" for="dueSession">Session</label>
                <select name="session_id" id="dueSession" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All sessions</option>
                    @foreach($sessions as $s)
                        <option value="{{ $s->id }}" {{ request('session_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-bold text-slate-600 mb-1">Fee Group</label>
                <select name="fee_group_id" class="w-full border border-slate-300 rounded-lg p-2 bg-slate-50">
                    <option value="">All Fee Groups</option>
                    @foreach($feeGroups as $fg)
                        <option value="{{ $fg->id }}" {{ request('fee_group_id') == $fg->id ? 'selected' : '' }}>{{ $fg->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2 px-4 rounded-lg shadow-sm transition">
                    Filter Due Fees
                </button>
                @if(request()->hasAny(['search', 'class_id', 'section_id', 'session_id', 'fee_group_id', 'ageing', 'include_left']))
                    <a href="{{ route('fees.due') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-3 rounded-lg border border-slate-300">Reset</a>
                @endif
            </div>
            <label class="sm:col-span-6 flex items-center space-x-2 text-slate-600">
                <input type="checkbox" name="include_left" value="1" {{ $includeLeft ? 'checked' : '' }} class="rounded border-slate-300">
                <span>Include students who have left (transferred / inactive)</span>
            </label>
        </form>
        @if(!$includeLeft && $leftCount)
            <div class="mt-3 text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                {{ $leftCount }} student(s) who have left still owe fees and are hidden from this list.
                <a class="font-bold underline" href="{{ request()->fullUrlWithQuery(['include_left' => 1, 'page' => null]) }}">Show them</a>
            </div>
        @endif
    </div>

    <!-- Due Fees Table (Exact match to demo) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-sm text-slate-800">Unpaid Student Accounts (Total: {{ $dueStudents->total() }})</h3>
            <span class="text-xs text-red-600 font-bold bg-red-50 border border-red-200 px-2.5 py-0.5 rounded-full">
                Pending Arrears
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-100 text-slate-600 uppercase font-bold text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-3">
                            <input type="checkbox" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" onclick="document.querySelectorAll('.js-remind').forEach(function (c) { c.checked = this.checked; }, this)" title="Tick all on this page">
                        </th>
                        <th class="py-3 px-3">#</th>
                        <th class="py-3 px-3">Admission No</th>
                        <th class="py-3 px-3">Student Name</th>
                        <th class="py-3 px-3">Parent Name</th>
                        <th class="py-3 px-3">Fee Groups</th>
                        <th class="py-3 px-3">Oldest Due</th>
                        <th class="py-3 px-3 text-right">Total Amount</th>
                        <th class="py-3 px-3 text-right">Paid Amount</th>
                        <th class="py-3 px-3 text-right">Discount</th>
                        <th class="py-3 px-3 text-right">Due Amount</th>
                        <th class="py-3 px-3 text-right">Late Fine</th>
                        <th class="py-3 px-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($dueStudents as $idx => $st)
                    @php
                        $tot = $st->feeAllocations->sum(fn ($a) => $a->gross_amount);
                        $discount = $st->feeAllocations->sum(fn ($a) => (float) $a->discount_amount);
                        $paid = $st->feeAllocations->sum(fn ($a) => (float) $a->paid_amount);
                        $due = $st->feeAllocations->sum(fn ($a) => $a->balance);
                        $fine = $fineByStudent[$st->id] ?? 0;
                        $open = $st->feeAllocations->filter(fn ($a) => $a->balance > 0);
                        $groupNames = $open->map(fn ($a) => $a->feeMaster?->feeType?->feeGroup?->name)->filter()->unique();
                        $oldestDue = $open->map(fn ($a) => $a->feeMaster?->due_date)->filter()->min();
                    @endphp
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3 px-3">
                            <input type="checkbox" form="bulkReminderForm" name="student_ids[]" value="{{ $st->id }}" class="js-remind rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        </td>
                        <td class="py-3 px-3 font-semibold text-slate-400">{{ $dueStudents->firstItem() + $idx }}</td>
                        <td class="py-3 px-3 font-mono font-bold text-slate-800">{{ $st->admission_no }}</td>
                        <td class="py-3 px-3 font-bold text-slate-800">
                            {{ $st->first_name }} {{ $st->last_name }}
                            @if($st->status !== 'active')<span class="ml-1 bg-slate-200 text-slate-700 font-bold px-1.5 py-0.5 rounded text-[9px] uppercase">Left · {{ $st->status }}</span>@endif
                            <div class="text-[10px] text-slate-500 font-normal">{{ $st->latestEnrollment?->schoolClass?->name ?? '—' }}</div>
                        </td>
                        <td class="py-3 px-3 text-slate-600">{{ $st->guardian?->father_name ?? '—' }}</td>
                        <td class="py-3 px-3">
                            @foreach($groupNames as $gn)
                                <span class="bg-indigo-50 text-indigo-700 font-semibold px-2 py-0.5 rounded text-[10px] inline-block mb-0.5">{{ $gn }}</span>
                            @endforeach
                        </td>
                        <td class="py-3 px-3 font-mono {{ $oldestDue && \Carbon\Carbon::parse($oldestDue)->isPast() ? 'text-red-600' : 'text-slate-600' }}">{{ $oldestDue ? \Carbon\Carbon::parse($oldestDue)->format('d M Y') : '—' }}</td>
                        <td class="py-3 px-3 text-right font-medium text-slate-700">₹{{ number_format($tot, 2) }}</td>
                        <td class="py-3 px-3 text-right font-medium text-emerald-600">₹{{ number_format($paid, 2) }}</td>
                        <td class="py-3 px-3 text-right text-slate-500">₹{{ number_format($discount, 2) }}</td>
                        <td class="py-3 px-3 text-right font-bold text-red-600">₹{{ number_format($due, 2) }}</td>
                        <td class="py-3 px-3 text-right text-amber-600 font-semibold">₹{{ number_format($fine, 2) }}</td>
                        <td class="py-3 px-3 text-right">
                            <div class="flex items-center justify-end space-x-1.5">
                                <a href="{{ route('fees.collect', ['student_id' => $st->id]) }}" class="bg-emerald-700 hover:bg-emerald-800 text-white font-bold px-2.5 py-1 rounded text-[10px]">
                                    Pay Now
                                </a>
                                <a href="{{ route('fees.statement', $st->id) }}" class="bg-slate-100 text-slate-700 hover:bg-slate-200 px-2 py-1 rounded text-[10px] font-bold" title="Printable statement of account">Statement</a>
                                @can('fees.configure')
                                <form action="{{ route('fees.reminders') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="student_ids[]" value="{{ $st->id }}">
                                    <button type="submit" class="bg-emerald-50 text-emerald-700 hover:bg-emerald-100 p-1 rounded text-xs" title="Queue a WhatsApp reminder (sent once a provider is connected)">
                                        <i class="fa-brands fa-whatsapp"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="13" class="text-center py-6 text-slate-400">Zero due records found for this filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($dueStudents->hasPages())<div class="px-5 py-3 border-t border-slate-100 text-xs">{{ $dueStudents->links() }}</div>@endif
    </div>
</div>
@endsection

