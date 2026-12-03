@extends('layouts.app')

@section('title', 'Website Pages & Sections')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200">
        <div>
            <a href="{{ route('website.index') }}" class="text-xs font-semibold text-sky-600 uppercase tracking-wider hover:underline"><i class="fa-solid fa-arrow-left"></i> School Website</a>
            <h1 class="text-2xl font-bold text-slate-800 mt-1">Pages &amp; Sections</h1>
            <p class="text-xs text-slate-500 mt-1">Every page of the public website and the sections on it, in the order they appear. Click any section to edit it.</p>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-[11px] uppercase text-slate-500">
                <tr><th class="text-left px-4 py-3">Page</th><th class="text-left px-4 py-3">Sections</th><th class="text-left px-4 py-3 hidden md:table-cell">Address</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody>
                @foreach ($pages as $key => $p)
                    <tr class="border-t border-slate-100 align-top">
                        <td class="px-4 py-3 w-56">
                            <div class="flex items-center gap-2 font-semibold text-slate-800"><i class="fa-solid {{ $p['icon'] }} text-sky-500 w-4"></i>{{ $p['label'] }}</div>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-1">
                                @foreach ($p['sections'] as $sk => $sec)
                                    @php $vis = empty($sec['visibility']) || $site->on($sec['visibility']); @endphp
                                    <a href="{{ route('website.content', $key) }}#sec-{{ $sk }}" class="text-[11px] px-2 py-0.5 rounded border {{ $vis ? 'bg-white border-slate-200 text-slate-600 hover:border-sky-400 hover:text-sky-700' : 'bg-slate-100 border-slate-200 text-slate-400 line-through' }}" title="{{ $vis ? 'Visible' : 'Hidden on the website' }}">{{ $sec['label'] }}</a>
                                @endforeach
                            </div>
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell text-xs text-slate-500 font-mono">{{ $key === 'global' ? 'all pages' : (parse_url(route($p['route']), PHP_URL_PATH) ?: '/') }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            @if ($key !== 'global')<a href="{{ route($p['route']) }}" target="_blank" class="text-xs text-slate-500 hover:text-sky-700 mr-3"><i class="fa-solid fa-eye"></i></a>@endif
                            <a href="{{ route('website.content', $key) }}" class="text-xs font-semibold bg-sky-600 hover:bg-sky-700 text-white px-3 py-1.5 rounded-lg">Edit</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
