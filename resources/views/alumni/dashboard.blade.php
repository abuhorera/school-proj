@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Alumni Dashboard')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('alumni._nav')

    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <!-- 5 KPI Stat Tiles -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-users"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Alumni on register</div>
                <div class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $totalAlumni }}</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Batches</div>
                <div class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $totalBatches }}</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-violet-50 text-violet-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">{{ $currentBatchYear ? 'Batch of ' . $currentBatchYear : 'Latest batch' }}</div>
                <div class="text-2xl font-black text-slate-900 leading-tight mt-0.5">{{ $currentBatchCount }}</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Verified ({{ $verifiedCount }})</div>
                <div class="text-2xl font-black text-emerald-600 leading-tight mt-0.5">{{ $verifiedPct }}%</div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1.5">
                    <div class="h-full bg-emerald-500 rounded-full" style="width: {{ $verifiedPct }}%;"></div>
                </div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition flex items-center gap-3.5">
            <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center text-lg shrink-0">
                <i class="fa-solid fa-address-card"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400 truncate">Own contact</div>
                <div class="text-2xl font-black text-orange-600 leading-tight mt-0.5">{{ $ownContactPct }}%</div>
                <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1.5">
                    <div class="h-full bg-orange-500 rounded-full" style="width: {{ $ownContactPct }}%;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main 12-Column Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Left 8 Columns -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Alumni by Batch -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-chart-column"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-800">Alumni by batch</h2>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-500 text-[11px] font-bold">
                        latest {{ count($batchCounts) }} batch{{ count($batchCounts) == 1 ? '' : 'es' }}
                    </span>
                </div>

                <div class="p-6">
                    @if($batchCounts->isEmpty())
                        <div class="py-10 text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mb-3">
                                <i class="fa-solid fa-chart-simple"></i>
                            </div>
                            <div class="text-sm font-bold text-slate-800">No batches recorded yet</div>
                            <p class="text-xs text-slate-400 mt-1 max-w-md mx-auto">Once alumni are added with their graduating batch year, the distribution appears here.</p>
                        </div>
                    @else
                        <div class="flex items-end gap-3 h-44 pt-6 overflow-x-auto">
                            @foreach($batchCounts as $b)
                                @php
                                    $hPct = $maxBatchCount > 0 ? max(12, round(($b->count / $maxBatchCount) * 100)) : 10;
                                @endphp
                                <a href="{{ route('alumni.index', ['batch' => $b->batch_year]) }}"
                                   title="Batch of {{ $b->batch_year }}: {{ $b->count }}"
                                   class="flex-1 min-w-[44px] flex flex-col items-center justify-end h-full group">
                                    <span class="text-xs font-extrabold text-slate-800 mb-1.5">{{ $b->count }}</span>
                                    <span class="w-full max-w-[44px] rounded-t-lg transition-opacity group-hover:opacity-85"
                                          style="height: {{ $hPct }}%; min-height: 10px; background: linear-gradient(180deg, #feb64e 0%, #ff8c00 100%);"></span>
                                    <span class="text-[11px] font-bold text-slate-500 mt-2 group-hover:text-amber-600 transition">{{ $b->batch_year }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Recently Added -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center space-x-2.5">
                        <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <h2 class="text-sm font-black text-slate-800">Recently added</h2>
                    </div>
                    <a href="{{ route('alumni.index') }}"
                       class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-200 text-slate-700 font-bold text-[11px] transition">
                        View all &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                            <tr>
                                <th class="py-3 px-4">Name</th>
                                <th class="py-3 px-4">Batch</th>
                                <th class="py-3 px-4">Last Class</th>
                                <th class="py-3 px-4">Source</th>
                                <th class="py-3 px-4 text-right"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            @forelse($recentlyAdded as $al)
                                <tr class="hover:bg-slate-50/70 transition">
                                    <td class="py-3 px-4">
                                        <a href="{{ route('alumni.show', $al->id) }}" class="flex items-center gap-2.5 group">
                                            @if($al->photo)
                                                <img src="{{ asset('storage/' . $al->photo) }}" alt="" class="w-8 h-8 rounded-full object-cover shrink-0 border border-slate-200">
                                            @else
                                                <span class="w-8 h-8 rounded-full bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center text-[11px] font-black shrink-0">
                                                    {{ $al->initials }}
                                                </span>
                                            @endif
                                            <span class="font-bold text-slate-900 group-hover:text-amber-600 transition">{{ $al->full_name }}</span>
                                        </a>
                                    </td>
                                    <td class="py-3 px-4 font-bold text-slate-700">{{ $al->batch_year ?? '—' }}</td>
                                    <td class="py-3 px-4 text-slate-600">{{ $al->last_class_name ? $al->last_class_name . ($al->last_section_name ? ' · ' . $al->last_section_name : '') : '—' }}</td>
                                    <td class="py-3 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 font-bold text-[10px]">{{ ucfirst($al->source) }}</span>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <a href="{{ route('alumni.show', $al->id) }}" title="View"
                                           class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-50 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 border border-slate-200 transition">
                                            <i class="fa-solid fa-eye text-xs"></i>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-10 text-center text-slate-400">No alumni on the register yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Right 4 Columns -->
        <div class="lg:col-span-4 space-y-6">
            <!-- Data Health -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <div class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-heart-pulse"></i>
                    </div>
                    <h3 class="text-sm font-black text-slate-800">Data health</h3>
                </div>

                <div class="p-5 space-y-3 text-xs">
                    <div class="divide-y divide-slate-100">
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-600">No phone or email at all</span>
                            <span class="px-2.5 py-0.5 rounded-full font-black text-xs {{ $noContactCount == 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $noContactCount }}
                            </span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-600">Contact is a parent's, not their own</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-black text-xs">
                                {{ $parentContactCount }}
                            </span>
                        </div>
                        <div class="py-2.5 flex items-center justify-between gap-2">
                            <span class="text-slate-600">Not yet verified</span>
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 font-black text-xs">
                                {{ $unverifiedCount }}
                            </span>
                        </div>
                    </div>

                    <p class="pt-2 border-t border-slate-100 text-[11px] text-slate-400 leading-relaxed">
                        Contact details are copied from the student record, which usually holds a parent's number. Edit a profile when an alumnus shares their own.
                    </p>
                </div>
            </div>

            <!-- Who joins the register -->
            <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
                <div class="px-5 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center space-x-2">
                    <div class="w-7 h-7 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <h3 class="text-sm font-black text-slate-800">Who joins the register</h3>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <p class="text-slate-500 leading-relaxed">
                        Passed-out students are always added. Students who left early (TC / withdrawn) can be added one by one from the
                        <a href="{{ route('alumni.index', ['tab' => 'leavers']) }}" class="text-indigo-600 font-bold hover:underline">Leavers</a>
                        tab, or automatically:
                    </p>

                    <form action="{{ route('alumni.settings') }}" method="POST">
                        @csrf
                        @method('PUT')
                        <label for="include_leavers" class="flex items-center gap-3 p-3 rounded-xl bg-slate-50/80 hover:bg-indigo-50/40 border border-slate-200/80 cursor-pointer transition">
                            <input id="include_leavers" name="include_leavers" onchange="this.form.submit()" type="checkbox" value="1"
                                   {{ optional($settings)->include_leavers ? 'checked' : '' }}
                                   class="rounded text-indigo-600 focus:ring-indigo-500 border-slate-300">
                            <span class="font-bold text-slate-800">Add leavers automatically</span>
                        </label>
                    </form>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <span class="text-[11px] text-slate-400">
                            Last synced: <strong class="text-slate-600">{{ optional($settings)->last_synced_at ? $settings->last_synced_at->diffForHumans() : 'Never' }}</strong>
                        </span>
                        <form action="{{ route('alumni.sync') }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold text-[11px] transition inline-flex items-center space-x-1.5 cursor-pointer">
                                <i class="fa-solid fa-arrows-rotate"></i>
                                <span>Sync now</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
