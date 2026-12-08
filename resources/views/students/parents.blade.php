@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <!-- Student SIS Subnav -->
    @include('students.partials.subnav')

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-black text-slate-800 tracking-tight flex items-center space-x-2">
                <i class="fa-solid fa-people-roof text-purple-600"></i>
                <span>Parents & Guardians Directory</span>
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">Every verified parent account linked with student candidate profiles and emergency contacts</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-xs">
            <span class="bg-purple-50 text-purple-700 font-extrabold px-3 py-1.5 rounded-xl border border-purple-200">
                Total Parent Accounts: {{ $totalParents }}
            </span>
            <form method="POST" action="{{ route('students.parent-account.bulk') }}">
                @csrf
                <input type="hidden" name="download_csv" value="1">
                <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white font-bold px-3 py-1.5 rounded-xl transition">
                    <i class="fa-solid fa-key mr-1"></i>Bulk Provision Parent Logins (CSV)
                </button>
            </form>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-rose-50 border border-rose-200 text-rose-700 p-3.5 rounded-xl text-xs space-y-1">
            @foreach($errors->all() as $err)
                <p>{{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('students.parents') }}" class="flex flex-col sm:flex-row items-center gap-3 text-xs">
            <div class="flex-1 w-full">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Search parent by name, phone number or ward name..." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-purple-500">
            </div>
            <div class="flex items-center space-x-2 w-full sm:w-auto">
                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold py-2 px-4 rounded-lg transition">
                    Search Parents
                </button>
                <a href="{{ route('students.parents') }}" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 px-3 rounded-lg transition">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Data Table (Exact match to demo) -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-600 font-bold uppercase text-[10px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">Parent / Guardian</th>
                        <th class="py-3 px-4">Father Phone</th>
                        <th class="py-3 px-4">Mother Name</th>
                        <th class="py-3 px-4">Enrolled Children</th>
                        <th class="py-3 px-4">Residential Address</th>
                        <th class="py-3 px-4">Portal Login</th>
                        <th class="py-3 px-4 text-center">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($parents as $p)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3.5 px-4 font-bold text-slate-800">
                            <div class="flex items-center space-x-2.5">
                                <span class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 font-bold flex items-center justify-center text-xs">
                                    <i class="fa-solid fa-user-shield"></i>
                                </span>
                                <div>
                                    <div>{{ $p->father_name ?? 'Parent' }}</div>
                                    <div class="text-[10px] text-slate-400 font-normal">Primary Guardian</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono font-bold text-slate-700 whitespace-nowrap">
                            {{ $p->father_phone ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">
                            {{ $p->mother_name ?? '-' }}
                        </td>
                        <td class="py-3.5 px-4">
                            @if($p->student)
                            <a href="{{ route('students.show', $p->student->id) }}" class="inline-flex items-center space-x-1.5 p-1 px-2 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 transition">
                                <i class="fa-solid fa-graduation-cap text-[10px]"></i>
                                <span class="font-bold text-xs">{{ $p->student->first_name }} {{ $p->student->last_name }}</span>
                                <span class="text-[9px] text-blue-500 font-mono">({{ $p->student->admission_no }})</span>
                            </a>
                            @else
                            <span class="text-slate-400">-</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-slate-600 text-[11px] max-w-xs truncate">
                            {{ $p->address ?? 'On Campus Record' }}
                        </td>
                        <td class="py-3.5 px-4">
                            @if($p->parentAccount)
                                @if($p->parentAccount->is_active === false)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 font-bold text-[10px]">Suspended</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">Active</span>
                                @endif
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $p->parentAccount->email }}</div>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-bold text-[10px]">Not Provisioned</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                            @php
                                $suggestedEmail = $p->parentAccount?->email
                                    ?? $p->parent_email
                                    ?? ($p->father_phone ? 'parent.' . preg_replace('/\D+/', '', $p->father_phone) . '@parent.local' : '');
                            @endphp
                            <div class="inline-flex items-center space-x-1.5">
                                <button type="button"
                                        data-open-parent-modal
                                        data-action="{{ route('students.parent-account.provision', $p->id) }}"
                                        data-parent-name="{{ $p->father_name ?: ($p->mother_name ?: 'Parent / Guardian') }}"
                                        data-email="{{ $suggestedEmail }}"
                                        data-has-account="{{ $p->parentAccount ? '1' : '0' }}"
                                        data-must-change="{{ $p->parentAccount ? ($p->parentAccount->must_change_password ? '1' : '0') : '1' }}"
                                        data-is-active="{{ $p->parentAccount ? ($p->parentAccount->is_active === false ? '0' : '1') : '1' }}"
                                        class="px-2.5 py-1 rounded-lg {{ $p->parentAccount ? 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200' : 'bg-amber-600 hover:bg-amber-700 text-white' }} font-bold text-[10px] transition">
                                    <i class="fa-solid fa-user-pen mr-1"></i>{{ $p->parentAccount ? 'Edit Credentials' : 'Add Credentials' }}
                                </button>
                                @if($p->parentAccount)
                                    <form method="POST" action="{{ route('students.parent-account.toggle-status', $p->id) }}">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 rounded-lg {{ $p->parentAccount->is_active === false ? 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700' : 'bg-rose-50 hover:bg-rose-100 text-rose-700' }} font-bold text-[10px] transition" title="{{ $p->parentAccount->is_active === false ? 'Activate Account' : 'Suspend Account' }}">
                                            {{ $p->parentAccount->is_active === false ? 'Activate' : 'Suspend' }}
                                        </button>
                                    </form>
                                @endif
                                @if($p->father_phone)
                                <a href="tel:{{ $p->father_phone }}" class="p-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 transition inline-block" title="Call Guardian">
                                    <i class="fa-solid fa-phone text-xs"></i>
                                </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="py-8 text-center text-slate-400">
                            No parent accounts found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($parents->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $parents->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Manage Parent Credentials Modal -->
<div id="parent-credentials-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70">
    <div class="bg-white w-full max-w-md rounded-2xl border border-slate-200 shadow-2xl p-5 space-y-4 text-xs">
        <div class="flex items-start justify-between">
            <div>
                <h2 class="text-sm font-black text-slate-900">Manage Parent Login Credentials</h2>
                <p id="pcm-parent-label" class="text-[11px] text-slate-500 mt-0.5">Add or update login email, password, and access status.</p>
            </div>
            <button type="button" id="pcm-close" class="text-slate-400 hover:text-slate-700 p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="pcm-form" method="POST" action="" class="space-y-3">
            @csrf
            <input type="hidden" name="manage_form" value="1">

            <div>
                <label for="pcm-email" class="block font-bold text-slate-700 mb-1">Parent Login Email</label>
                <input id="pcm-email" type="email" name="email" required placeholder="parent@example.com" class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-indigo-500">
            </div>

            <div>
                <label for="pcm-password" class="block font-bold text-slate-700 mb-1">
                    Password <span id="pcm-pw-hint" class="font-normal text-slate-400">(leave blank to keep existing)</span>
                </label>
                <input id="pcm-password" type="text" name="password" minlength="6" maxlength="100" placeholder="Minimum 6 characters" class="w-full px-3 py-2 rounded-xl border border-slate-300 focus:outline-indigo-500">
            </div>

            <div class="space-y-2 pt-1">
                <label class="flex items-center space-x-2 cursor-pointer text-slate-700">
                    <input id="pcm-must-change" type="checkbox" name="must_change_password" value="1" class="rounded border-slate-300 text-indigo-600">
                    <span>Require password change on next login</span>
                </label>
                <label class="flex items-center space-x-2 cursor-pointer text-slate-700">
                    <input id="pcm-is-active" type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-emerald-600">
                    <span>Account active (uncheck to suspend login)</span>
                </label>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                <button type="button" id="pcm-cancel" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold">Cancel</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold">Save Credentials</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
    var modal = document.getElementById('parent-credentials-modal');
    var form = document.getElementById('pcm-form');
    var label = document.getElementById('pcm-parent-label');
    var emailInput = document.getElementById('pcm-email');
    var pwInput = document.getElementById('pcm-password');
    var pwHint = document.getElementById('pcm-pw-hint');
    var mustChange = document.getElementById('pcm-must-change');
    var isActive = document.getElementById('pcm-is-active');
    if (!modal || !form) return;

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('[data-open-parent-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var hasAcc = btn.getAttribute('data-has-account') === '1';
            form.setAttribute('action', btn.getAttribute('data-action'));
            label.textContent = 'Guardian: ' + (btn.getAttribute('data-parent-name') || 'Parent');
            emailInput.value = btn.getAttribute('data-email') || '';
            pwInput.value = '';
            pwInput.required = !hasAcc;
            pwHint.textContent = hasAcc ? '(leave blank to keep existing password)' : '(required, min 6 characters)';
            mustChange.checked = btn.getAttribute('data-must-change') === '1';
            isActive.checked = btn.getAttribute('data-is-active') === '1';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            emailInput.focus();
        });
    });

    document.getElementById('pcm-close')?.addEventListener('click', closeModal);
    document.getElementById('pcm-cancel')?.addEventListener('click', closeModal);
    modal.addEventListener('mousedown', function (e) {
        if (e.target === modal) closeModal();
    });
})();
</script>
@endpush
@endsection

