@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Teachers Roster - Human Resource')

@section('content')
<div class="space-y-6">
    @include('staff.partials.subnav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <!-- Header -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </span>
                <h1 class="text-lg font-black text-slate-800">Teachers &amp; Faculty Directory</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Manage teaching faculty, class-teacher assignments, subject allocations, and Teacher Portal logins</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @can('teachers.permissions')
            <a href="{{ route('teacher-access.index') }}" class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 rounded-xl text-xs font-bold transition flex items-center space-x-1.5">
                <i class="fa-solid fa-user-shield text-xs"></i>
                <span>Teacher Permissions</span>
            </a>
            @endcan
            <a href="{{ route('staff.teachers.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-xs">
                <i class="fa-solid fa-user-plus text-xs"></i>
                <span>Add Teacher</span>
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Teachers</span>
            <h4 class="text-2xl font-black text-slate-800 mt-1">{{ $totalTeachers }}</h4>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Faculty</span>
            <h4 class="text-2xl font-black text-emerald-600 mt-1">{{ $activeTeachers }}</h4>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Portal Logins Linked</span>
            <h4 class="text-2xl font-black text-indigo-600 mt-1">{{ $withLoginCount }}</h4>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-100 shadow-2xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Class Teachers</span>
            <h4 class="text-2xl font-black text-purple-600 mt-1">{{ $classTeachersCount }}</h4>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4">
        <form method="GET" action="{{ route('staff.teachers') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Teacher</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, ID, email, designation..." class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Assigned Class</label>
                <select name="class_id" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Classes</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}" {{ (string) request('class_id') === (string) $cls->id ? 'selected' : '' }}>{{ $cls->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
                <select name="status" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs transition">
                    <i class="fa-solid fa-filter mr-1"></i>Filter
                </button>
                <a href="{{ route('staff.teachers') }}" class="px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs transition">Reset</a>
            </div>
        </form>
    </div>

    <!-- Teachers Table -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">Teachers Roster ({{ $teachers->total() }})</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">Teacher</th>
                        <th class="py-3 px-4">Employee ID</th>
                        <th class="py-3 px-4">Role &amp; Qualification</th>
                        <th class="py-3 px-4">Class &amp; Subject Assignments</th>
                        <th class="py-3 px-4">Portal Account</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($teachers as $t)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center">
                                    {{ strtoupper(substr($t->first_name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-bold text-slate-900">{{ $t->full_name }}</div>
                                    <div class="text-[10px] text-slate-400">{{ $t->phone ?? '—' }} • {{ $t->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-4 font-mono font-bold text-slate-800">{{ $t->employee_id }}</td>
                        <td class="py-3 px-4">
                            <div class="font-semibold text-slate-800">{{ $t->designation }}</div>
                            <div class="text-[10px] text-slate-500">{{ $t->department }}{{ $t->qualification ? ' • ' . $t->qualification : '' }}</div>
                        </td>
                        <td class="py-3 px-4 space-y-1">
                            @foreach($t->inChargeSections as $sec)
                                <span class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-bold text-[10px]">
                                    Class Teacher: {{ $sec->schoolClass?->name }} - {{ $sec->name }}
                                </span>
                            @endforeach
                            @foreach($t->classSubjects->take(4) as $cs)
                                <span class="inline-block px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-semibold text-[10px]">
                                    {{ $cs->schoolClass?->name }}{{ $cs->section ? '-' . $cs->section->name : '' }}: {{ $cs->subject?->name ?? 'Subject' }}
                                </span>
                            @endforeach
                            @if($t->classSubjects->count() > 4)
                                <span class="text-[10px] text-slate-400">+{{ $t->classSubjects->count() - 4 }} more</span>
                            @endif
                            @if($t->inChargeSections->isEmpty() && $t->classSubjects->isEmpty())
                                <span class="text-slate-400 text-[11px]">No class/subject assigned yet</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            @if($t->user)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $t->user->is_active === false ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700' }}">
                                    {{ $t->user->is_active === false ? 'Suspended' : 'Active' }} ({{ $t->user->role_label }})
                                </span>
                                <div class="text-[10px] text-slate-400 font-mono mt-0.5">{{ $t->user->email }}</div>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-bold text-[10px]">No Login</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $t->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                {{ ucfirst($t->status) }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center space-x-1.5">
                                <a href="{{ route('staff.edit', $t->id) }}" class="px-2.5 py-1 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 rounded-lg font-bold text-[10px] transition">
                                    Edit / Login
                                </a>
                                @if($t->user)
                                    @can('teachers.permissions')
                                    <a href="{{ route('teacher-access.edit', $t->user->id) }}" class="px-2.5 py-1 bg-amber-50 text-amber-700 hover:bg-amber-100 rounded-lg font-bold text-[10px] transition">
                                        Permissions
                                    </a>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-slate-400">
                            No teachers found. Click <strong>Add Teacher</strong> to onboard your first faculty member.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($teachers->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $teachers->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
