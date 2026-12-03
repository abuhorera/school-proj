@extends('layouts.app')

@section('title', 'School Website')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <div class="text-xs font-semibold text-sky-600 uppercase tracking-wider mb-1">Public Website</div>
            <h1 class="text-2xl font-bold text-slate-800">{{ $site('school.short_name') }} Website</h1>
            <p class="text-xs text-slate-500 mt-1">Edit every page, section, image, button and list on the public website. Changes go live as soon as you save.</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('website.content', 'global') }}" class="bg-white border border-slate-300 hover:border-sky-400 text-slate-700 font-semibold text-xs px-3.5 py-2 rounded-lg transition flex items-center gap-2"><i class="fa-solid fa-sliders"></i> Global Settings</a>
            <a href="{{ route('site.home') }}" target="_blank" class="bg-sky-600 hover:bg-sky-700 text-white font-semibold text-xs px-3.5 py-2 rounded-lg shadow-sm transition flex items-center gap-2"><i class="fa-solid fa-arrow-up-right-from-square"></i> View Website</a>
        </div>
    </div>

    {{-- Real numbers only --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Pages</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ count($pages) - 1 }}</div>
            <div class="text-[11px] text-slate-400">{{ $sectionCount }} editable sections</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Website enquiries</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $enquiries['total'] }}</div>
            <div class="text-[11px] text-slate-400">{{ $enquiries['contact'] }} contact messages</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">New (not contacted)</div>
            <div class="text-2xl font-bold {{ $enquiries['new'] ? 'text-amber-600' : 'text-slate-800' }} mt-1">{{ $enquiries['new'] }}</div>
            <div class="text-[11px] text-slate-400">status “New”</div>
        </div>
        <div class="bg-white p-4 rounded-xl border border-slate-200">
            <div class="text-[11px] font-semibold text-slate-500 uppercase">Last content change</div>
            <div class="text-sm font-bold text-slate-800 mt-2">{{ $lastUpdated ? \Illuminate\Support\Carbon::parse($lastUpdated)->format('d M Y, h:i A') : 'Never — showing defaults' }}</div>
            <div class="text-[11px] text-slate-400">{{ count($hidden) }} section(s) hidden</div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
        {{-- Pages --}}
        <div class="xl:col-span-2">
            <h2 class="text-sm font-bold text-slate-700 mb-3">Edit content by page</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($pages as $key => $p)
                    <div class="bg-white rounded-xl border border-slate-200 hover:border-sky-400 hover:shadow-md transition p-4 flex flex-col">
                        <div class="flex items-start gap-3">
                            <div class="w-10 h-10 rounded-lg {{ $key === 'global' ? 'bg-indigo-50 text-indigo-600' : 'bg-sky-50 text-sky-600' }} grid place-items-center text-lg shrink-0"><i class="fa-solid {{ $p['icon'] }}"></i></div>
                            <div class="min-w-0">
                                <h3 class="font-bold text-slate-800 text-sm">{{ $p['label'] }}</h3>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $p['desc'] }}</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-1 mt-3">
                            @foreach (array_slice($p['sections'], 0, 6, true) as $sk => $sec)
                                <a href="{{ route('website.content', $key) }}#sec-{{ $sk }}" class="text-[10px] bg-slate-100 hover:bg-sky-100 hover:text-sky-700 text-slate-600 px-2 py-0.5 rounded">{{ \Illuminate\Support\Str::limit($sec['label'], 26) }}</a>
                            @endforeach
                            @if (count($p['sections']) > 6)<span class="text-[10px] text-slate-400 px-1">+{{ count($p['sections']) - 6 }} more</span>@endif
                        </div>
                        <div class="flex items-center justify-between mt-auto pt-3">
                            <a href="{{ route($p['route']) }}" target="_blank" class="text-[11px] text-slate-500 hover:text-sky-700"><i class="fa-solid fa-eye"></i> View</a>
                            <a href="{{ route('website.content', $key) }}" class="text-xs font-semibold text-sky-700 hover:text-sky-900">Edit {{ count($p['sections']) }} sections <i class="fa-solid fa-arrow-right"></i></a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="space-y-5">
            {{-- Latest enquiries --}}
            <div class="bg-white rounded-xl border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-700">Latest website enquiries</h2>
                    @if (Route::has('front-office.admission-enquiries'))<a href="{{ route('front-office.admission-enquiries') }}" class="text-[11px] text-sky-700 font-semibold">Open</a>@endif
                </div>
                @forelse ($enquiries['latest'] as $e)
                    <div class="px-4 py-2.5 border-b border-slate-50 last:border-0 text-xs">
                        <div class="flex justify-between gap-2"><span class="font-semibold text-slate-800 truncate">{{ $e->name }}</span><span class="text-slate-400 shrink-0">{{ $e->created_at?->diffForHumans() }}</span></div>
                        <div class="text-slate-500 truncate">{{ $e->source === 'Website Contact' ? 'Contact message' : ('Admission · ' . ($e->class_applying_for ?: 'class not given')) }} · {{ $e->status }}</div>
                    </div>
                @empty
                    <p class="px-4 py-6 text-xs text-slate-400 text-center">No enquiries from the website yet.</p>
                @endforelse
            </div>

            {{-- Hidden sections --}}
            <div class="bg-white rounded-xl border border-slate-200">
                <div class="px-4 py-3 border-b border-slate-100"><h2 class="text-sm font-bold text-slate-700">Hidden sections</h2></div>
                @forelse ($hidden as $h)
                    <a href="{{ route('website.content', $h['page']) }}#sec-{{ $h['section'] }}" class="flex justify-between px-4 py-2 text-xs border-b border-slate-50 last:border-0 hover:bg-slate-50">
                        <span class="text-slate-700">{{ $h['label'] }}</span><span class="text-slate-400">{{ $h['pageLabel'] }}</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-xs text-slate-400 text-center">All sections are visible.</p>
                @endforelse
            </div>

            <div class="bg-gradient-to-br from-sky-900 to-indigo-900 rounded-xl p-4 text-white text-xs leading-relaxed">
                <div class="font-bold text-sm mb-1"><i class="fa-solid fa-lightbulb text-amber-300"></i> Tips</div>
                <ul class="list-disc pl-4 space-y-1 text-slate-200">
                    <li>In titles, wrap words in <code class="bg-white/10 px-1 rounded">{braces}</code> to show them in gold.</li>
                    <li>Use the <b>Show</b> switch on a section to hide it without losing its content.</li>
                    <li><b>Restore defaults</b> puts a section back to the original text.</li>
                    <li>News and events from the ERP (Notices / Events) appear automatically.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
