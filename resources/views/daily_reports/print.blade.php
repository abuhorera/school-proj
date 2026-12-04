<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Teaching Report - {{ $report->staff?->full_name }} ({{ $report->report_date?->format('d-m-Y') }})</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
    <script>
        if (typeof tailwind === 'undefined') {
            document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
        }
    </script>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; }
        }
        .log-table th, .log-table td { border: 1px solid #475569; }
    </style>
</head>
<body class="bg-slate-100 p-4 md:p-6 font-sans antialiased text-slate-900">
    <div class="max-w-3xl mx-auto mb-4 flex items-center justify-between no-print">
        <a href="javascript:window.history.back()" class="px-3 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700">Back</a>
        <button onclick="window.print()" class="px-4 py-1.5 bg-purple-700 hover:bg-purple-800 text-white font-bold rounded-lg text-xs cursor-pointer">Print Daily Report</button>
    </div>

    <div class="max-w-3xl mx-auto bg-white p-6 border-2 border-slate-800">
        <div class="text-center border-b-2 border-slate-800 pb-3">
            <h1 class="text-lg font-black uppercase text-slate-900">{{ $school?->name ?? 'School Name' }}</h1>
            @if($school?->address)
                <p class="text-[10px] text-slate-600">{{ $school->address }}</p>
            @endif
            <div class="mt-2 inline-block px-3 py-0.5 bg-slate-900 text-white text-[10px] font-black uppercase tracking-widest">
                Teacher Daily Teaching Log &amp; Diary
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 py-3 text-xs border-b border-slate-300">
            <div><strong>Teacher Name:</strong> {{ $report->staff?->full_name ?? '—' }}</div>
            <div><strong>Employee ID:</strong> {{ $report->staff?->employee_id ?? '—' }}</div>
            <div><strong>Report Date:</strong> {{ $report->report_date?->format('l, d/m/Y') }}</div>
            <div><strong>Status:</strong> <span class="uppercase font-bold">{{ $report->status }}</span> ({{ $report->periods_taught }}/{{ $report->periods_scheduled }} periods)</div>
        </div>

        <table class="w-full log-table border-collapse text-[11px] mt-4">
            <thead class="bg-slate-100 font-bold text-slate-800">
                <tr>
                    <th class="p-1.5 text-left">Period</th>
                    <th class="p-1.5 text-left">Class / Subject</th>
                    <th class="p-1.5 text-center">Att.</th>
                    <th class="p-1.5 text-left">Topic &amp; Method</th>
                    <th class="p-1.5 text-left">Classwork &amp; Homework</th>
                </tr>
            </thead>
            <tbody>
                @forelse($report->entries as $en)
                <tr>
                    <td class="p-1.5 align-top font-semibold">{{ $en->period_label }}<div class="text-[9px] uppercase text-slate-500">{{ $en->period_status }}</div></td>
                    <td class="p-1.5 align-top">
                        <strong>{{ $en->schoolClass?->name ?? '—' }}{{ $en->section ? '-' . $en->section->name : '' }}</strong>
                        <div class="text-[10px]">{{ $en->subject?->name ?? '—' }}</div>
                    </td>
                    <td class="p-1.5 text-center align-top">{{ $en->students_total !== null ? ($en->students_present . '/' . $en->students_total) : '—' }}</td>
                    <td class="p-1.5 align-top">
                        <div class="font-semibold">{{ $en->topic_taught ?: '—' }}</div>
                        @if($en->teaching_method)
                            <div class="text-[9.5px] text-slate-500">{{ $en->teaching_method }}</div>
                        @endif
                    </td>
                    <td class="p-1.5 align-top space-y-1">
                        @if($en->classwork_summary)
                            <div><strong>CW:</strong> {{ $en->classwork_summary }}</div>
                        @endif
                        @if($en->homework_assigned)
                            <div><strong>HW:</strong> {{ $en->homework_assigned }}</div>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="p-4 text-center text-slate-400">No entries recorded.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="mt-4 space-y-1.5 text-xs">
            @if($report->day_summary)
                <div><strong>Day Summary:</strong> {{ $report->day_summary }}</div>
            @endif
            @if($report->discipline_or_issue_notes)
                <div><strong>Discipline / Facility Notes:</strong> {{ $report->discipline_or_issue_notes }}</div>
            @endif
            @if($report->reviewer_remarks)
                <div><strong>Principal / Admin Remarks:</strong> {{ $report->reviewer_remarks }}</div>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-10 mt-10 pt-4 text-center text-xs">
            <div>
                <div class="h-8"></div>
                <div class="border-t border-slate-500 pt-1 font-bold">Teacher Signature</div>
            </div>
            <div>
                <div class="h-8"></div>
                <div class="border-t border-slate-500 pt-1 font-bold">Principal / Coordinator Signature</div>
            </div>
        </div>
    </div>
</body>
</html>
