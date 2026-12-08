@extends('layouts.app')

@section('title', 'Lab Reports - Utilization & Breakage')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Reports & Analytics',
        'subtitle' => 'Utilization metrics, class practical coverage, teacher engagement, and breakage audit.',
        'hideSetupBtn' => true
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Practicals Logged</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $totalPracticals }}</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-book-open"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Student Visits</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ $totalStudentVisits }}</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-users"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Practical Lab Hours</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ round($totalPracticals * 0.75, 1) }}h</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="fa-solid fa-clock"></i></span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Damaged / Lost</div>
                <div class="text-2xl font-black mt-1 {{ $totalBreakageLost > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $totalBreakageLost }}</div>
            </div>
            <span class="w-10 h-10 rounded-xl {{ $totalBreakageLost > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0"><i class="fa-solid fa-heart-crack"></i></span>
        </div>
    </div>

    <!-- Reports Panel -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Period Range & CSV Toolbar -->
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'month', 'lab' => $labFilter]) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $range === 'month' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    This Month
                </a>
                <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'last_month', 'lab' => $labFilter]) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $range === 'last_month' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    Last Month
                </a>
                <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => 'session', 'lab' => $labFilter]) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $range === 'session' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    This Session
                </a>
            </div>

            <form method="GET" action="{{ route('labs.reports') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <input type="hidden" name="range" value="{{ $range }}">
                <select name="lab" onchange="this.form.submit()"
                        class="py-2 px-3 rounded-xl border border-slate-200 bg-white font-semibold text-slate-700">
                    <option value="">All labs in use</option>
                    @foreach($allLabs as $l)
                        <option value="{{ $l->id }}" {{ $labFilter == $l->id ? 'selected' : '' }}>{{ $l->name }}</option>
                    @endforeach
                </select>
                <a href="{{ route('labs.reports', ['tab' => $tab, 'range' => $range, 'lab' => $labFilter, 'export' => $tab === 'breakage' ? 'breakage' : 'sessions']) }}"
                   class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 font-bold text-slate-700 inline-flex items-center gap-1.5 transition">
                    <i class="fa-solid fa-file-csv text-emerald-600"></i> Export CSV
                </a>
            </form>
        </div>

        <!-- 5 Sub-Tabs -->
        <div class="px-5 pt-2 bg-slate-50/40 border-b border-slate-100 flex items-center gap-1 overflow-x-auto text-xs font-bold text-slate-600">
            @foreach([
                'labs' => 'Use by Lab',
                'classes' => 'Classes',
                'teachers' => 'Teachers',
                'breakage' => 'Breakage & Loss',
                'incidents' => 'Incidents'
            ] as $tKey => $tLbl)
                <a href="{{ route('labs.reports', ['tab' => $tKey, 'range' => $range, 'lab' => $labFilter]) }}"
                   class="py-2.5 px-4 border-b-2 transition whitespace-nowrap {{ $tab === $tKey ? 'border-indigo-600 text-indigo-700 bg-white rounded-t-lg' : 'border-transparent hover:text-slate-900' }}">
                    {{ $tLbl }}
                </a>
            @endforeach
        </div>

        <div class="overflow-x-auto">
            @if($tab === 'labs')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Lab</th>
                            <th class="px-4 py-3 text-center">Practicals</th>
                            <th class="px-4 py-3 text-center">Timetabled</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-center">Hours</th>
                            <th class="px-4 py-3 text-center">Visits</th>
                            <th class="px-5 py-3">Last Practical</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($labsData as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $r['lab']->name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $r['lab']->code }} · {{ $r['lab']->floor }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-black text-slate-900">{{ $r['practicals'] }}</td>
                                <td class="px-4 py-3 text-center text-slate-400">—</td>
                                <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">Active</span></td>
                                <td class="px-4 py-3 text-center font-bold">{{ $r['hours'] }}h</td>
                                <td class="px-4 py-3 text-center font-bold">{{ $r['visits'] }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $r['last_practical'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-6 py-10 text-center text-slate-400">No lab utilization data in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($tab === 'classes')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Class Section</th>
                            <th class="px-4 py-3 text-center">Practicals</th>
                            <th class="px-4 py-3 text-center">Student Visits</th>
                            <th class="px-5 py-3">Last Practical</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($classesData as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $r['section']->class->name ?? '' }} ({{ $r['section']->name }})</td>
                                <td class="px-4 py-3 text-center font-black">{{ $r['practicals'] }}</td>
                                <td class="px-4 py-3 text-center font-bold">{{ $r['visits'] }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $r['last_practical'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-6 py-10 text-center text-slate-400">No class practicals recorded in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($tab === 'teachers')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Teacher</th>
                            <th class="px-4 py-3 text-center">Practicals</th>
                            <th class="px-4 py-3 text-center">Labs Used</th>
                            <th class="px-4 py-3 text-center">Student Visits</th>
                            <th class="px-5 py-3">Last Practical</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($teachersData as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $r['teacher']->first_name }} {{ $r['teacher']->last_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $r['teacher']->designation }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-black">{{ $r['practicals'] }}</td>
                                <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-bold">{{ $r['labs_used'] }} labs</span></td>
                                <td class="px-4 py-3 text-center font-bold">{{ $r['visits'] }}</td>
                                <td class="px-5 py-3 text-slate-500">{{ $r['last_practical'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-slate-400">No teacher practicals logged in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($tab === 'breakage')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Item</th>
                            <th class="px-4 py-3">Lab</th>
                            <th class="px-4 py-3 text-center">Issued</th>
                            <th class="px-4 py-3 text-center">Returned</th>
                            <th class="px-4 py-3 text-center">Used Up</th>
                            <th class="px-4 py-3 text-center">Damaged</th>
                            <th class="px-4 py-3 text-center">Lost</th>
                            <th class="px-5 py-3 text-center">Still Out</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($breakageData as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $r['item']->name }}</td>
                                <td class="px-4 py-3">{{ $r['lab']->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-center font-black">{{ $r['issued'] }}</td>
                                <td class="px-4 py-3 text-center font-bold text-emerald-600">{{ $r['returned'] }}</td>
                                <td class="px-4 py-3 text-center text-slate-400">{{ $r['consumed'] }}</td>
                                <td class="px-4 py-3 text-center font-black text-rose-600">{{ $r['damaged'] }}</td>
                                <td class="px-4 py-3 text-center font-black text-rose-600">{{ $r['lost'] }}</td>
                                <td class="px-5 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold text-[10px]">{{ $r['still_out'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-6 py-10 text-center text-slate-400">Nothing issued, damaged, or lost in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>

            @elseif($tab === 'incidents')
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                        <tr>
                            <th class="px-5 py-3 w-12">#</th>
                            <th class="px-4 py-3">Lab</th>
                            <th class="px-4 py-3 text-center">Minor</th>
                            <th class="px-4 py-3 text-center">Moderate</th>
                            <th class="px-4 py-3 text-center">Serious</th>
                            <th class="px-5 py-3 text-center">Still Open</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        @forelse($incidentsData as $idx => $r)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 font-bold text-slate-900">{{ $r['lab']->name }}</td>
                                <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 font-bold">{{ $r['minor'] }}</span></td>
                                <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold">{{ $r['moderate'] }}</span></td>
                                <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold">{{ $r['serious'] }}</span></td>
                                <td class="px-5 py-3 text-center font-black text-rose-600">{{ $r['open'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-6 py-10 text-center text-slate-400">No incidents reported in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</div>
@endsection
