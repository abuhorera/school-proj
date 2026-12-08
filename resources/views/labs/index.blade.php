@extends('layouts.app')

@section('title', 'Lab Management - Directory')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Lab Management',
        'subtitle' => 'Science labs, computer rooms, specialist benches, equipment stock, and safety tracking.'
    ])

    <!-- 4 KPI Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Labs in Use</div>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ $labsInUse }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Active teaching laboratories</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-flask"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Practicals This Month</div>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ $practicalsThisMonth }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Completed lab sessions</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-book-open"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Open Incidents</div>
                <div class="text-2xl font-black mt-1 {{ $openIncidents > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $openIncidents }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Pending safety resolution</div>
            </div>
            <span class="w-10 h-10 rounded-xl {{ $openIncidents > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-500' }} flex items-center justify-center shrink-0">
                <i class="fa-solid fa-shield-halved"></i>
            </span>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-start justify-between gap-3">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Idle 30+ Days</div>
                <div class="text-2xl font-black {{ $labsUnused30Days > 0 ? 'text-amber-600' : 'text-slate-900' }} mt-1">{{ $labsUnused30Days }}</div>
                <div class="text-[11px] text-slate-500 mt-1">Unused laboratories</div>
            </div>
            <span class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-clock"></i>
            </span>
        </div>
    </div>

    <!-- Directory Panel -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Toolbar -->
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('labs.index') }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ empty($kind) || $kind === 'all' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    All Labs <span class="opacity-80 ml-1">{{ $labs->count() }}</span>
                </a>
                @foreach(['physics' => 'Physics', 'chemistry' => 'Chemistry', 'biology' => 'Biology', 'computer' => 'Computer'] as $kKey => $kLabel)
                    <a href="{{ route('labs.index', ['kind' => $kKey, 'q' => $search]) }}"
                       class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition {{ $kind === $kKey ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                        {{ $kLabel }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('labs.index') }}" class="flex items-center gap-2">
                @if($kind)<input type="hidden" name="kind" value="{{ $kind }}">@endif
                <div class="relative">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Search lab or code..."
                           class="text-xs py-2 pl-8 pr-3 rounded-xl border border-slate-200 bg-white focus:border-indigo-500 focus:outline-none w-52 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2.5 text-slate-400 text-xs"></i>
                </div>
                <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold cursor-pointer">Filter</button>
                @if($kind || $search)
                    <a href="{{ route('labs.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 w-12">#</th>
                        <th class="px-4 py-3">Laboratory</th>
                        <th class="px-4 py-3">Kind</th>
                        <th class="px-4 py-3">In-Charge</th>
                        <th class="px-4 py-3">Capacity</th>
                        <th class="px-4 py-3 text-center">Equipment</th>
                        <th class="px-4 py-3 text-center">Practicals (30d)</th>
                        <th class="px-4 py-3 text-center">Incidents</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                    @forelse($labs as $index => $lab)
                        @php
                            $practicalsCount = $lab->sessions()->where('session_date', '>=', now()->subDays(30))->count();
                            $incidentsCount = $lab->incidents()->where('status', 'open')->count();
                            $itemsCount = $lab->items()->count();
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-3.5 text-slate-400 font-mono text-[11px]">{{ $index + 1 }}</td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('labs.show', $lab->id) }}" class="font-bold text-slate-900 hover:text-indigo-600 text-sm">
                                        {{ $lab->name }}
                                    </a>
                                    @if(!$lab->is_active)
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[10px] font-bold">Inactive</span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 font-mono">
                                    {{ $lab->code }} · {{ $lab->floor ?? 'Floor 1' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-[11px] font-bold">{{ $lab->kind_label }}</span>
                            </td>
                            <td class="px-4 py-3.5">
                                @if($lab->inchargeStaff)
                                    <div class="font-bold text-slate-900">{{ $lab->inchargeStaff->first_name }} {{ $lab->inchargeStaff->last_name }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $lab->inchargeStaff->designation ?? 'Teacher' }}</div>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5">
                                <strong class="text-slate-900">{{ $lab->stations_count }}</strong>
                                <span class="text-slate-400 text-[11px]">benches / {{ $lab->seats_count }} seats</span>
                            </td>
                            <td class="px-4 py-3.5 text-center font-bold text-slate-800">
                                {{ $itemsCount }}
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($practicalsCount > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[11px]">{{ $practicalsCount }}</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-center">
                                @if($incidentsCount > 0)
                                    <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 font-black text-[10px]">{{ $incidentsCount }} open</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <a href="{{ route('labs.show', $lab->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-200 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-eye"></i> View
                                    </a>
                                    <a href="{{ route('labs.edit', $lab->id) }}"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-[11px] font-bold transition inline-flex items-center gap-1">
                                        <i class="fa-solid fa-pen-to-square"></i> Edit
                                    </a>
                                    <a href="{{ route('labs.rules', $lab->id) }}" target="_blank"
                                       class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-amber-50 hover:text-amber-700 hover:border-amber-200 text-slate-600 text-[11px] font-bold transition inline-flex items-center gap-1"
                                       title="Print Safety Rules Poster">
                                        <i class="fa-solid fa-print"></i> Rules
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-2.5 text-lg">
                                    <i class="fa-solid fa-flask"></i>
                                </div>
                                <div class="font-bold text-slate-700 text-sm">No laboratories configured yet</div>
                                <p class="text-xs text-slate-400 mt-1">Click <strong>Set Up a Lab</strong> above to designate your first lab room.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50/70 border-t border-slate-100 text-[11px] text-slate-500 flex items-center gap-2">
            <i class="fa-solid fa-circle-info text-indigo-500"></i>
            <span>Physical rooms come from Classroom Management. A lab preserves its session and issue history even if rooms change later.</span>
        </div>
    </div>
</div>

<!-- Modal: Set Up a Lab -->
<div id="lbSetup" onclick="if(event.target===this) closeSetupLabModal()"
     class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-flask"></i>
                </span>
                <div>
                    <h3 class="text-sm font-black text-slate-800">Set Up a Laboratory</h3>
                    <p class="text-[11px] text-slate-400">Link a campus room as a specialist teaching lab</p>
                </div>
            </div>
            <button type="button" onclick="closeSetupLabModal()" class="w-8 h-8 rounded-lg hover:bg-slate-200/70 text-slate-500 flex items-center justify-center cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form action="{{ route('labs.store') }}" method="POST" class="p-6 space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Select Room <span class="text-rose-500">*</span></label>
                <select id="lbRoom" name="room_id" required
                        class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                    <option value="">Pick the room…</option>
                    @foreach($rooms as $rm)
                        <option value="{{ $rm->id }}">{{ $rm->room_number }} · {{ $rm->name ?: 'Classroom' }} (Capacity: {{ $rm->capacity ?? 30 }})</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-400 mt-1">Rooms are managed under Classroom Management.</p>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Lab Name</label>
                <input type="text" id="lbName" name="name" maxlength="100" placeholder="e.g. Senior Chemistry Lab"
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                <p class="text-[11px] text-slate-400 mt-1">Leave blank to inherit the room's name.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Lab Kind <span class="text-rose-500">*</span></label>
                    <select id="lbKind" name="lab_kind" required
                            class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <option value="physics">Physics lab</option>
                        <option value="chemistry">Chemistry lab</option>
                        <option value="biology">Biology lab</option>
                        <option value="science">Science lab (combined)</option>
                        <option value="computer">Computer lab</option>
                        <option value="language">Language lab</option>
                        <option value="maths">Maths lab</option>
                        <option value="geography">Geography lab</option>
                        <option value="atl">Tinkering / robotics lab</option>
                        <option value="home_science">Home science lab</option>
                        <option value="other" selected>Other lab</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">In-Charge</label>
                    <select id="lbIncharge" name="incharge_staff_id"
                            class="w-full text-xs py-2.5 px-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <option value="">Not yet</option>
                        @foreach($staffMembers as $sm)
                            <option value="{{ $sm->id }}">{{ $sm->first_name }} {{ $sm->last_name }} · {{ $sm->designation ?? 'Staff' }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <button type="button" onclick="closeSetupLabModal()"
                        class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 cursor-pointer">Cancel</button>
                <button type="submit"
                        class="px-5 py-2 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                    <i class="fa-solid fa-check mr-1"></i> Create Lab
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openSetupLabModal() {
    document.getElementById('lbSetup')?.classList.remove('hidden');
}
function closeSetupLabModal() {
    document.getElementById('lbSetup')?.classList.add('hidden');
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSetupLabModal();
});
</script>
@endsection
