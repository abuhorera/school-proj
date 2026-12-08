@extends('layouts.app')

@section('title', $lab->name . ' - Laboratory Details')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => $lab->name,
        'subtitle' => ($lab->code ?? 'LAB') . ' · ' . ($lab->floor ?? 'Floor 1') . ' · ' . $lab->kind_label,
        'hideSetupBtn' => true
    ])

    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <!-- Workspace Tabs & Quick Actions -->
        <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'overview']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'overview' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-circle-info"></i> Overview
                </a>
                <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'equipment']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'equipment' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-screwdriver-wrench"></i> Equipment <span class="opacity-80">{{ $equipment->count() }}</span>
                </a>
                <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'sessions']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'sessions' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-book-open"></i> Practicals <span class="opacity-80">{{ $sessions->count() }}</span>
                </a>
                <a href="{{ route('labs.show', ['id' => $lab->id, 'tab' => 'incidents']) }}"
                   class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5 {{ $tab === 'incidents' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    <i class="fa-solid fa-shield-halved"></i> Incidents <span class="opacity-80">{{ $incidents->count() }}</span>
                </a>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('labs.edit', $lab->id) }}"
                   class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                    <i class="fa-solid fa-pen-to-square"></i> Edit Lab
                </a>
                <form action="{{ route('labs.toggle_active', $lab->id) }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="px-3.5 py-1.5 rounded-xl text-xs font-bold transition cursor-pointer inline-flex items-center gap-1.5 {{ $lab->is_active ? 'bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white' }}">
                        <i class="fa-solid {{ $lab->is_active ? 'fa-power-off' : 'fa-check' }}"></i>
                        {{ $lab->is_active ? 'Switch Off' : 'Switch On' }}
                    </button>
                </form>
            </div>
        </div>

        <div class="p-6 space-y-6">
            @if($tab === 'overview')
                <!-- 4 KPI Stats -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Practicals This Month</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $practicalsThisMonth }}</div>
                        @if($lastPracticalDate)
                            <div class="text-[11px] text-slate-500 mt-1">Last on {{ $lastPracticalDate }}</div>
                        @endif
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Student Visits</div>
                        <div class="text-2xl font-black text-indigo-600 mt-1">{{ $studentVisitsThisMonth }}</div>
                        <div class="text-[11px] text-slate-500 mt-1">Logged this month</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Workstations</div>
                        <div class="text-2xl font-black text-slate-900 mt-1">{{ $lab->stations_count }}</div>
                        <div class="text-[11px] text-slate-500 mt-1">{{ $lab->seats_count }} student seats</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Open Incidents</div>
                        <div class="text-2xl font-black mt-1 {{ $openIncidentsCount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $openIncidentsCount }}</div>
                        <div class="text-[11px] text-slate-500 mt-1">Active safety alerts</div>
                    </div>
                </div>

                <!-- About & Today Split -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center gap-2 text-xs font-black uppercase tracking-wider text-slate-800">
                            <i class="fa-solid fa-circle-info text-indigo-600"></i> About This Lab
                        </div>
                        <div class="p-5 divide-y divide-slate-100 text-xs">
                            <div class="py-2.5 flex justify-between gap-4">
                                <span class="text-slate-400 font-semibold">Kind</span>
                                <span class="font-bold text-slate-900">{{ $lab->kind_label }}</span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <span class="text-slate-400 font-semibold">In-Charge</span>
                                <span class="text-right">
                                    @if($lab->inchargeStaff)
                                        <strong class="text-slate-900 block">{{ $lab->inchargeStaff->first_name }} {{ $lab->inchargeStaff->last_name }}</strong>
                                        <span class="text-[11px] text-slate-400">{{ $lab->inchargeStaff->designation }}</span>
                                    @else
                                        <span class="text-slate-400 italic">Not assigned</span>
                                    @endif
                                </span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <span class="text-slate-400 font-semibold">Lab Assistant</span>
                                <span class="font-bold text-slate-800">
                                    {{ $lab->assistantStaff ? $lab->assistantStaff->first_name . ' ' . $lab->assistantStaff->last_name : 'Not assigned' }}
                                </span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <span class="text-slate-400 font-semibold">Subjects</span>
                                <span class="flex flex-wrap justify-end gap-1">
                                    @if(count($subjectNames) > 0)
                                        @foreach($subjectNames as $sn)
                                            <span class="px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 font-bold text-[11px]">{{ $sn }}</span>
                                        @endforeach
                                    @else
                                        <span class="text-slate-400 italic">All science subjects</span>
                                    @endif
                                </span>
                            </div>
                            <div class="py-2.5 flex justify-between gap-4">
                                <span class="text-slate-400 font-semibold">Linked Room</span>
                                <span class="font-bold text-slate-900">
                                    @if($lab->room)
                                        {{ $lab->room->room_number }} · {{ $lab->room->name }}
                                    @else
                                        <span class="text-slate-400 italic">None</span>
                                    @endif
                                </span>
                            </div>
                            @if($lab->notes)
                                <div class="pt-3 text-[11px] text-slate-500 leading-relaxed">{{ $lab->notes }}</div>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 overflow-hidden flex flex-col">
                        <div class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                            <span class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-calendar-day text-emerald-600"></i> In This Lab Today
                            </span>
                            <a href="{{ route('labs.sessions.create', ['lab' => $lab->id]) }}"
                               class="px-3 py-1 rounded-xl text-[11px] font-bold text-white transition"
                               style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">
                                <i class="fa-solid fa-plus mr-1"></i> Log Practical
                            </a>
                        </div>
                        <div class="p-5 flex-1">
                            @if($todaySessions->count() > 0)
                                <div class="divide-y divide-slate-100 text-xs">
                                    @foreach($todaySessions as $ts)
                                        <div class="py-3 first:pt-0 last:pb-0">
                                            <div class="flex items-center justify-between gap-2">
                                                <strong class="text-slate-900">{{ $ts->experiment }}</strong>
                                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[11px]">{{ $ts->start_time }}–{{ $ts->end_time }}</span>
                                            </div>
                                            <div class="text-[11px] text-slate-500 mt-1">
                                                {{ $ts->section ? $ts->section->class->name . ' (' . $ts->section->name . ')' : '' }}
                                                · {{ $ts->teacher ? $ts->teacher->first_name . ' ' . $ts->teacher->last_name : '' }}
                                                · <strong class="text-emerald-700">{{ $ts->present_count }} present</strong>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="h-full flex flex-col items-center justify-center py-8 text-center text-xs text-slate-400">
                                    <i class="fa-regular fa-calendar-xmark text-2xl text-slate-300 mb-2"></i>
                                    No practicals logged today yet.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Safety Rules Card -->
                <div class="rounded-2xl border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-xs font-black uppercase tracking-wider text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-amber-600"></i> Lab Safety Guidelines
                        </span>
                        <a href="{{ route('labs.rules', $lab->id) }}" target="_blank"
                           class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-print"></i> Print Poster
                        </a>
                    </div>
                    <div class="p-5">
                        @if($lab->safety_rules)
                            <ul class="space-y-2 text-xs text-slate-700 list-disc pl-5 leading-relaxed">
                                @foreach(explode("\n", $lab->safety_rules) as $rule)
                                    @if(trim($rule))
                                        <li>{{ trim($rule) }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        @else
                            <p class="text-xs text-slate-400 italic">No specific safety rules entered. Edit this lab profile to customize safety rules.</p>
                        @endif
                    </div>
                </div>

            @elseif($tab === 'equipment')
                <!-- Quick Add Equipment & Consumables -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <form action="{{ route('labs.items.store', $lab->id) }}" method="POST"
                          class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        @csrf
                        <h3 class="text-xs font-black text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-microscope text-indigo-600"></i> Link Campus Asset as Equipment
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <select name="asset_id" required class="sm:col-span-6 text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                                <option value="">Pick asset…</option>
                                @foreach($availableAssets as $ast)
                                    <option value="{{ $ast->id }}">{{ $ast->name }} · {{ $ast->asset_tag ?? 'AST' }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="station_no" placeholder="Bench / PC"
                                   class="sm:col-span-4 text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                            <button type="submit" class="sm:col-span-2 py-2 px-3 rounded-xl text-xs font-bold text-white cursor-pointer"
                                    style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Add</button>
                        </div>
                    </form>

                    <form action="{{ route('labs.items.store', $lab->id) }}" method="POST"
                          class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                        @csrf
                        <h3 class="text-xs font-black text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-vial text-cyan-600"></i> Add Consumable Stock
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                            <select name="inventory_item_id" required class="sm:col-span-6 text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                                <option value="">Pick consumable…</option>
                                @foreach($availableInventory as $inv)
                                    <option value="{{ $inv->id }}">{{ $inv->name }} (Stock: {{ $inv->stock_quantity ?? 0 }})</option>
                                @endforeach
                            </select>
                            <input type="number" name="qty" min="1" value="10" placeholder="Qty"
                                   class="sm:col-span-4 text-xs py-2 px-3 rounded-xl border border-slate-200 bg-white">
                            <button type="submit" class="sm:col-span-2 py-2 px-3 rounded-xl text-xs font-bold text-white cursor-pointer"
                                    style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);">Add</button>
                        </div>
                    </form>
                </div>

                <!-- Equipment Table -->
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 w-12">#</th>
                                <th class="px-4 py-3">Item</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Bench / Qty</th>
                                <th class="px-4 py-3">Condition / Store Stock</th>
                                <th class="px-4 py-3 text-center">Out Now</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($equipment as $idx => $eq)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <strong class="text-slate-900">{{ $eq->name }}</strong>
                                        @if($eq->asset && $eq->asset->asset_tag)
                                            <span class="ml-1.5 text-[11px] font-mono text-slate-400">{{ $eq->asset->asset_tag }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px] font-bold">{{ ucfirst($eq->item_type) }}</span>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($eq->item_type === 'equipment')
                                            <span class="text-slate-600">{{ $eq->station_no ?: '—' }}</span>
                                        @else
                                            <strong class="text-slate-900">{{ $eq->qty }} {{ $eq->unit }}</strong>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if($eq->item_type === 'equipment')
                                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">{{ $eq->status }} · {{ $eq->condition }}</span>
                                        @else
                                            <span class="text-slate-500">{{ $eq->stock_in_store }} {{ $eq->unit }} in store</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($eq->out_now_qty > 0)
                                            <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 text-[10px] font-black">{{ $eq->out_now_qty }} out</span>
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <form action="{{ route('labs.items.destroy', ['id' => $lab->id, 'itemId' => $eq->id]) }}" method="POST" onsubmit="return confirm('Remove item from lab?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer">
                                                <i class="fa-solid fa-trash mr-1"></i> Remove
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-slate-400">
                                        No equipment or consumables registered yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            @elseif($tab === 'sessions')
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 w-12">#</th>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Class / Batch</th>
                                <th class="px-4 py-3">Experiment / Topic</th>
                                <th class="px-4 py-3">Teacher</th>
                                <th class="px-4 py-3 text-center">Present</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($sessions as $idx => $s)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <strong class="text-slate-900">{{ $s->session_date->format('d M Y') }}</strong>
                                        @if($s->start_time)
                                            <div class="text-[11px] text-slate-400">{{ $s->start_time }}–{{ $s->end_time }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <strong class="text-slate-800">{{ $s->section ? $s->section->class->name . ' (' . $s->section->name . ')' : $s->class_name }}</strong>
                                        @if($s->batch)
                                            <div class="text-[11px] text-slate-400">{{ $s->batch->name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <strong class="text-slate-900">{{ $s->experiment }}</strong>
                                        @if($s->notes)
                                            <div class="text-[11px] text-slate-400">{{ $s->notes }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">{{ $s->teacher ? $s->teacher->first_name . ' ' . $s->teacher->last_name : '—' }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-bold">{{ $s->present_count }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('labs.sessions.edit', $s->id) }}"
                                           class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-[11px] font-bold text-slate-700">
                                            Edit
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-slate-400">No practical sessions recorded for this lab yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            @elseif($tab === 'incidents')
                <div class="overflow-x-auto border border-slate-200 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-4 py-3 w-12">#</th>
                                <th class="px-4 py-3">Incident #</th>
                                <th class="px-4 py-3">What Happened</th>
                                <th class="px-4 py-3">Severity</th>
                                <th class="px-4 py-3">Occurred</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                            @forelse($incidents as $idx => $inc)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-4 py-3 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3 font-mono font-bold text-slate-900">
                                        <a href="{{ route('labs.incidents.show', $inc->id) }}" class="hover:text-indigo-600">{{ $inc->incident_no }}</a>
                                    </td>
                                    <td class="px-4 py-3">
                                        <strong class="text-slate-900">{{ $inc->title }}</strong>
                                        <div class="text-[11px] text-slate-400">{{ $inc->type_label }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $inc->severity === 'serious' ? 'bg-rose-100 text-rose-700' : ($inc->severity === 'moderate' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-700') }}">
                                            {{ ucfirst($inc->severity) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-[11px] text-slate-500">{{ $inc->occurred_at->format('d M Y, H:i') }}</td>
                                    <td class="px-4 py-3">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase {{ $inc->status === 'open' ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                                            {{ ucfirst($inc->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('labs.incidents.show', $inc->id) }}"
                                           class="px-2.5 py-1 rounded-lg border border-slate-200 hover:bg-slate-100 text-[11px] font-bold text-slate-700">
                                            View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-10 text-center text-slate-400">No incidents recorded for this lab.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
