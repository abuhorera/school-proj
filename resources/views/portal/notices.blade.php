@extends('layouts.app')

@section('title', 'Notices & Events — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'School Notices & Events',
        'subtitle' => 'Circulars, announcements, and upcoming campus events.',
        'routeName' => 'portal.notices',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">Notice Board</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($notices as $n)
                    <div class="p-4 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-black text-slate-900 text-sm">{{ $n->title }}</h3>
                            <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold text-[10px] uppercase">{{ $n->target_role }}</span>
                        </div>
                        <p class="text-slate-600 leading-relaxed">{{ $n->description ?? $n->content }}</p>
                        <div class="text-[11px] text-slate-400">
                            Published: {{ $n->published_date ? \Carbon\Carbon::parse($n->published_date)->format('d M Y') : '—' }}
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-slate-400">No active notices right now.</div>
                @endforelse
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-4 border-b border-slate-100">
                <h2 class="font-bold text-slate-800 text-sm">School Events</h2>
            </div>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($events as $ev)
                    <div class="p-4 space-y-1">
                        <div class="font-bold text-slate-900">{{ $ev->title }}</div>
                        @if($ev->description)
                            <div class="text-[11px] text-slate-600">{{ $ev->description }}</div>
                        @endif
                        <div class="text-[11px] text-indigo-600 font-semibold">
                            {{ $ev->event_date ? \Carbon\Carbon::parse($ev->event_date)->format('d M Y') : '' }}
                            @if($ev->location) • {{ $ev->location }} @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-slate-400">No scheduled events.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
