@extends('layouts.app')

@section('title', 'My Timetable — Student Portal')

@section('content')
<div class="space-y-6">
    @include('portal._header', [
        'title' => 'Weekly Class Timetable',
        'subtitle' => ($academic['class_name'] ?? 'Class') . (!empty($academic['section_name']) ? ' - ' . $academic['section_name'] : ''),
        'routeName' => 'portal.timetable',
        'user' => $user,
        'students' => $students,
        'selectedStudent' => $selectedStudent,
    ])

    @if(!$selectedStudent)
        <div class="bg-white p-8 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            No linked student profile found.
        </div>
    @elseif($timeSlots->isEmpty())
        <div class="bg-white p-10 rounded-2xl border border-slate-200 text-center text-xs text-slate-500">
            Timetable slots have not been configured by the school yet.
        </div>
    @else
        @php $todayName = now()->format('l'); @endphp
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold text-slate-600 uppercase tracking-wider">Time / Period</th>
                        @foreach($days as $day)
                            <th class="px-4 py-3 text-left font-bold uppercase tracking-wider {{ $day === $todayName ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600' }}">
                                {{ $day }}
                                @if($day === $todayName)
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-600 text-white text-[9px]">Today</span>
                                @endif
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($timeSlots as $slot)
                        <tr class="{{ $slot->is_break ? 'bg-amber-50/40' : 'hover:bg-slate-50/70' }}">
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="font-bold text-slate-800">{{ $slot->name }}</div>
                                <div class="text-[10px] text-slate-500 font-mono">
                                    {{ \Carbon\Carbon::parse($slot->start_time)->format('H:i') }} – {{ \Carbon\Carbon::parse($slot->end_time)->format('H:i') }}
                                </div>
                            </td>
                            @foreach($days as $day)
                                @php $entry = $matrix[$day][$slot->id] ?? null; @endphp
                                <td class="px-4 py-3 align-top {{ $day === $todayName ? 'bg-indigo-50/30' : '' }}">
                                    @if($slot->is_break)
                                        <span class="inline-block px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold text-[10px]">Break</span>
                                    @elseif($entry)
                                        <div class="font-bold text-slate-900">{{ $entry->subject?->name ?? 'Subject' }}</div>
                                        @if($entry->teacher)
                                            <div class="text-[10px] text-slate-500 mt-0.5">{{ $entry->teacher->first_name }} {{ $entry->teacher->last_name }}</div>
                                        @endif
                                        @if($entry->room_number)
                                            <div class="text-[10px] text-indigo-600 font-semibold">Room {{ $entry->room_number }}</div>
                                        @endif
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
