<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Report{{ count($cards) === 1 ? ' - ' . $cards[0]['student']->full_name : ' - Class Batch' }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/all.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" media="print" onload="this.media='all'">
    <script src="{{ asset('js/tailwind.cdn.js') }}"></script>
    <script>
        if (typeof tailwind === 'undefined') {
            document.write('<script src="https://cdn.tailwindcss.com"><\/script>');
        }
    </script>
    <style>
        @page {
            size: A4 portrait;
            margin: 8mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; padding: 0 !important; margin: 0 !important; }
            .report-sheet {
                box-shadow: none !important;
                border-radius: 0 !important;
                margin: 0 auto !important;
                padding: 14px 18px !important;
                max-width: 100% !important;
                border: 1.5px solid #1e293b !important;
            }
            .page-break { page-break-after: always; }
        }
        .cbse-table th,
        .cbse-table td {
            border: 1px solid #475569;
        }
    </style>
</head>
<body class="bg-slate-100 p-4 md:p-6 font-sans antialiased text-slate-900">

@php
    $fmt = function ($val) {
        if ($val === null || $val === '') {
            return '—';
        }
        if (is_numeric($val)) {
            return (string) (float) number_format((float) $val, 2, '.', '');
        }
        return (string) $val;
    };

    $monogram = collect(preg_split('/\s+/', trim((string) ($school->name ?? ''))))
        ->filter()
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->take(3)
        ->implode('');

    $accreditation = array_filter([
        ($compliance?->board) ? $compliance->board . ' Curriculum' : null,
        ($compliance?->affiliation_no) ? 'Affiliation No: ' . $compliance->affiliation_no : null,
        ($school->code ?? null) ? 'School Code: ' . $school->code : null,
    ]);

    $gradingLegend = $grades->isNotEmpty()
        ? $grades->sortByDesc('min_percentage')->map(fn ($g) =>
            $fmt($g->min_percentage) . '%-' . $fmt($g->max_percentage) . '%=' . $g->name
        )->implode(', ')
        : '91%-100%=A1, 81%-90%=A2, 71%-80%=B1, 61%-70%=B2, 51%-60%=C1, 41%-50%=C2, 33%-40%=D, 32% & Below=E';
@endphp

    <!-- Top Action Bar -->
    @php
        $resolvedPdfUrl = $pdfDownloadUrl ?? (count($cards) === 1
            ? route('exams.marksheet.pdf', array_filter([
                'student_id' => $cards[0]['student']->id,
                'exam_id' => $exam?->id,
                'term1_exam_id' => request('term1_exam_id'),
                'term2_exam_id' => request('term2_exam_id'),
                'single' => request()->boolean('single') ? 1 : null,
            ], fn ($v) => $v !== null))
            : route('exams.marksheet.pdf-all', request()->query()));
    @endphp
    <div class="max-w-[850px] mx-auto mb-4 flex items-center justify-between no-print">
        <a href="{{ $backUrl ?? 'javascript:window.history.back()' }}" class="px-3.5 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-50 transition flex items-center space-x-1.5">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back to Marksheets</span>
        </a>
        <div class="flex items-center space-x-2">
            @if($isCombined)
                <span class="px-2.5 py-1 bg-indigo-50 border border-indigo-200 text-indigo-800 rounded-lg text-[11px] font-bold">
                    Term 1 ({{ (float) ($t1Weight ?? 50) }}%) + Term 2 ({{ (float) ($t2Weight ?? 50) }}%) Combined Report
                </span>
            @endif
            <a href="{{ $resolvedPdfUrl }}" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-2">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Download PDF</span>
            </a>
            <button onclick="window.print()" class="px-5 py-2 bg-purple-700 hover:bg-purple-800 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-2 cursor-pointer">
                <i class="fa-solid fa-print"></i>
                <span>Print Official Report Card{{ count($cards) > 1 ? 's (' . count($cards) . ')' : '' }}</span>
            </button>
        </div>
    </div>

    @forelse($cards as $cardIdx => $card)
    @php
        $student = $card['student'];
        $subjectRows = $card['subjectRows'];
        $coScholasticRows = $card['coScholasticRows'];
        $disciplineRows = $card['disciplineRows'];
        $remark = $card['remark'];
        $totalScored = $card['totalScored'];
        $totalMax = $card['totalMax'];
        $percentage = $card['percentage'];
        $overallGrade = $card['overallGrade'];
        $overallResult = $card['overallResult'];
        $attendanceDisplay = $card['attendanceDisplay'];
        $rank = $card['rank'];
        $promotionRemark = $card['promotionRemark'];
        $reportDate = $card['reportDate'];

        $classLabel = trim(
            ($student->latestEnrollment->schoolClass->name ?? '')
            . ($student->latestEnrollment->section ? ' - ' . $student->latestEnrollment->section->name : ''),
            ' -'
        );
    @endphp

    <div class="report-sheet max-w-[850px] mx-auto bg-white p-6 md:p-7 rounded-xl shadow-md border-2 border-slate-800 mb-6 relative {{ $cardIdx < count($cards) - 1 ? 'page-break' : '' }}">
        @if($exam && !$exam->is_published)
        <div class="mb-2 px-3 py-1 bg-amber-50 border border-amber-300 text-amber-900 rounded text-[10px] font-bold text-center uppercase tracking-wider">
            Draft Preview — Result Not Yet Published
        </div>
        @endif

        <!-- 1. Official School Header -->
        <div class="flex items-center border-b-2 border-slate-800 pb-3">
            <div class="w-16 h-16 rounded-full border border-slate-300 bg-slate-50 text-slate-900 flex items-center justify-center font-black text-xl overflow-hidden shrink-0">
                @if($school->logo ?? null)
                    <img src="{{ asset($school->logo) }}" alt="Logo" class="w-full h-full object-contain">
                @else
                    {{ $monogram !== '' ? $monogram : '—' }}
                @endif
            </div>
            <div class="flex-1 text-center px-3 leading-snug">
                <h1 class="text-xl md:text-2xl font-black tracking-wide text-slate-900 uppercase">{{ $school->name ?? '' }}</h1>
                @if($accreditation)
                    <p class="text-[11px] font-bold text-slate-700 tracking-wide">{{ implode(' • ', $accreditation) }}</p>
                @endif
                @if($school->address ?? null)
                    <p class="text-[11px] font-semibold text-slate-700 uppercase">{{ $school->address }}</p>
                @endif
                <div class="text-[10.5px] text-slate-600 space-y-0.5 mt-0.5">
                    @if($school->phone ?? null)
                        <p>Contact No - <span class="font-semibold text-slate-800">{{ $school->phone }}</span></p>
                    @endif
                    @if($school->email ?? null)
                        <p>Email - <span class="font-semibold text-slate-800">{{ $school->email }}</span></p>
                    @endif
                    @if($school->website ?? null)
                        <p>Website - <span class="font-semibold text-slate-800">{{ $school->website }}</span></p>
                    @endif
                </div>
            </div>
            <div class="w-16 shrink-0"></div>
        </div>

        <!-- 2. Progress Report Banner -->
        <div class="text-center border-b border-slate-800 py-1.5 text-[11px] font-bold text-slate-900 leading-tight">
            <div class="uppercase tracking-wider text-xs font-black">
                PROGRESS REPORT{{ $sessionName ? ' : ' . $sessionName : '' }}{{ (!$isCombined && $exam) ? ' (' . $exam->name . ')' : '' }}
            </div>
            <div>Class: {{ $classLabel !== '' ? $classLabel : '—' }}</div>
            @if($sessionName)
                <div>Academic Session: Session {{ $sessionName }}</div>
            @endif
        </div>

        <!-- 3. Student Details Strip -->
        <div class="grid grid-cols-12 gap-2 py-2 px-1 text-[11px] border-b border-slate-800">
            <div class="col-span-7 space-y-0.5">
                <div><span class="font-semibold text-slate-600">Name:</span> <strong class="uppercase text-slate-900">{{ $student->full_name }}</strong></div>
                <div><span class="font-semibold text-slate-600">Father's Name:</span> <strong class="text-slate-900">{{ $student->guardian->father_name ?? '—' }}</strong></div>
                @if($student->guardian?->mother_name)
                <div><span class="font-semibold text-slate-600">Mother's Name:</span> <strong class="text-slate-900">{{ $student->guardian->mother_name }}</strong></div>
                @endif
                <div><span class="font-semibold text-slate-600">Date Of Birth:</span> <strong class="text-slate-900">{{ $student->date_of_birth ? \Carbon\Carbon::parse($student->date_of_birth)->format('d-m-Y') : '—' }}</strong></div>
            </div>
            <div class="col-span-5 space-y-0.5">
                <div><span class="font-semibold text-slate-600">Roll:</span> <strong>{{ $student->roll_number ?? '—' }}</strong> &nbsp;&nbsp; <span class="font-semibold text-slate-600">Student Id:</span> <strong class="font-mono">{{ $student->admission_number }}</strong></div>
                <div><span class="font-semibold text-slate-600">House:</span> <strong>{{ $student->house->name ?? '—' }}</strong></div>
                <div>
                    <span class="font-semibold text-slate-600">Result Status:</span>
                    @if($overallResult === 'PASSED')
                        <strong class="text-emerald-800">PASSED</strong>
                    @elseif($overallResult)
                        <strong class="text-rose-700">{{ $overallResult }}</strong>
                    @else
                        <span class="text-slate-500 font-semibold">Not assessed</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- 4. Scholastic Area Table (Term 1 + Term 2 + Overall) -->
        <div class="mt-2">
            <table class="w-full cbse-table border-collapse text-[10.5px]">
                <thead>
                    <tr class="bg-slate-100 font-bold text-center text-slate-900">
                        <th class="p-1.5 text-left uppercase">SCHOLASTIC AREA</th>
                        <th colspan="5" class="p-1">Term 1</th>
                        <th colspan="5" class="p-1">Term 2</th>
                        <th colspan="2" class="p-1">
                            Overall
                            @if($isCombined && ((float) ($t1Weight ?? 50) != 50.0 || (float) ($t2Weight ?? 50) != 50.0))
                                <div class="text-[8px] font-semibold text-slate-600">{{ (float) $t1Weight }}% T1 + {{ (float) $t2Weight }}% T2</div>
                            @endif
                        </th>
                    </tr>
                    <tr class="bg-slate-50 font-semibold text-center text-slate-800 leading-tight">
                        <th class="p-1.5 text-left">Subject</th>
                        <th class="p-1 w-11">Periodic<br><span class="text-[9px] font-bold">10</span></th>
                        <th class="p-1 w-11">Note Book<br><span class="text-[9px] font-bold">5</span></th>
                        <th class="p-1 w-9">SEA<br><span class="text-[9px] font-bold">5</span></th>
                        <th class="p-1 w-14">Half Yearly<br><span class="text-[9px] font-bold">80</span></th>
                        <th class="p-1 w-11">Total<br><span class="text-[9px] font-bold">100</span></th>
                        <th class="p-1 w-11">Periodic<br><span class="text-[9px] font-bold">10</span></th>
                        <th class="p-1 w-11">Note Book<br><span class="text-[9px] font-bold">5</span></th>
                        <th class="p-1 w-9">SEA<br><span class="text-[9px] font-bold">5</span></th>
                        <th class="p-1 w-12">Annual<br><span class="text-[9px] font-bold">80</span></th>
                        <th class="p-1 w-11">Total<br><span class="text-[9px] font-bold">100</span></th>
                        <th class="p-1 w-14">Grand Total<br><span class="text-[9px] font-bold">100</span></th>
                        <th class="p-1 w-10">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($subjectRows as $row)
                    @php
                        $t1 = $row['t1'];
                        $t2 = $row['t2'];
                    @endphp
                    <tr class="text-center">
                        <td class="px-2 py-1 text-left font-bold text-slate-900 uppercase">{{ $row['subject'] }}</td>
                        <!-- Term 1 -->
                        <td class="p-1">{{ $t1 ? $fmt($t1['periodic']) : '—' }}</td>
                        <td class="p-1">{{ $t1 ? $fmt($t1['notebook']) : '—' }}</td>
                        <td class="p-1">{{ $t1 ? $fmt($t1['sea']) : '—' }}</td>
                        <td class="p-1 {{ ($t1 && $t1['is_absent']) ? 'text-rose-600 font-bold' : '' }}">{{ $t1 ? $fmt($t1['written']) : '—' }}</td>
                        <td class="p-1 font-bold {{ ($t1 && $t1['is_absent']) ? 'text-rose-600' : 'text-slate-900' }}">{{ $t1 ? $fmt($t1['total']) : '—' }}</td>
                        <!-- Term 2 -->
                        <td class="p-1">{{ $t2 ? $fmt($t2['periodic']) : '—' }}</td>
                        <td class="p-1">{{ $t2 ? $fmt($t2['notebook']) : '—' }}</td>
                        <td class="p-1">{{ $t2 ? $fmt($t2['sea']) : '—' }}</td>
                        <td class="p-1 {{ ($t2 && $t2['is_absent']) ? 'text-rose-600 font-bold' : '' }}">{{ $t2 ? $fmt($t2['written']) : '—' }}</td>
                        <td class="p-1 font-bold {{ ($t2 && $t2['is_absent']) ? 'text-rose-600' : 'text-slate-900' }}">{{ $t2 ? $fmt($t2['total']) : '—' }}</td>
                        <!-- Overall -->
                        <td class="p-1 font-bold text-slate-900">{{ $fmt($row['grand_total']) }}</td>
                        <td class="p-1 font-bold text-slate-900">{{ $row['grade'] ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="13" class="p-4 text-center text-slate-400">No marks recorded.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            <!-- Grading Scale Legend -->
            <div class="border border-t-0 border-slate-600 px-2 py-1 text-center text-[9.5px] font-semibold text-slate-800 bg-slate-50/50">
                8 Point Grading Scale - ({{ $gradingLegend }}) *NA = Not Applicable, AB = Absent
            </div>
        </div>

        <!-- 5. Grand Total / Percentage / Rank / Grade Summary Bar -->
        <div class="grid grid-cols-4 gap-2 py-2 px-2 border-b border-slate-800 text-xs font-bold text-slate-900">
            <div>Grand Total: <span class="font-black">{{ $totalMax > 0 ? $fmt($totalScored) . '/' . $fmt($totalMax) : '—' }}</span></div>
            <div class="text-center">Percentage: <span class="font-black">{{ $percentage !== null ? $fmt($percentage) . '%' : '—' }}</span></div>
            <div class="text-center">Rank: <span class="font-black">{{ $rank ?? '—' }}</span></div>
            <div class="text-right">Grade: <span class="font-black">{{ $overallGrade ?? '—' }}</span></div>
        </div>

        <!-- 6. Co-Scholastic Area & Discipline (Side-by-Side 3-Point Grading Scale) -->
        <div class="grid grid-cols-2 gap-4 mt-3">
            <!-- Left: Co-Scholastic Area -->
            <div>
                <table class="w-full cbse-table border-collapse text-[10px]">
                    <thead>
                        <tr class="bg-slate-100 text-center font-bold text-slate-900">
                            <th colspan="3" class="p-1 leading-tight">
                                CO-SCHOLASTIC AREA<br>
                                <span class="text-[9px] font-semibold">(3 Point Grading Scale)</span>
                            </th>
                        </tr>
                        <tr class="bg-slate-50 font-bold text-slate-800">
                            <th class="px-2 py-1 text-left">Activity</th>
                            <th class="p-1 w-9 text-center">T1</th>
                            <th class="p-1 w-9 text-center">T2</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($coScholasticRows as $co)
                        <tr>
                            <td class="px-2 py-0.5 font-medium text-slate-800 uppercase">{{ $co['name'] }}</td>
                            <td class="p-0.5 text-center font-bold">{{ $co['t1'] ?? '—' }}</td>
                            <td class="p-0.5 text-center font-bold">{{ $co['t2'] ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="p-2 text-center text-slate-400">No co-scholastic areas recorded.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Right: Discipline -->
            <div>
                <table class="w-full cbse-table border-collapse text-[10px]">
                    <thead>
                        <tr class="bg-slate-100 text-center font-bold text-slate-900">
                            <th colspan="3" class="p-1 leading-tight">
                                DISCIPLINE<br>
                                <span class="text-[9px] font-semibold">(3 Point Grading Scale)</span>
                            </th>
                        </tr>
                        <tr class="bg-slate-50 font-bold text-slate-800">
                            <th class="px-2 py-1 text-left">Element</th>
                            <th class="p-1 w-9 text-center">T1</th>
                            <th class="p-1 w-9 text-center">T2</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($disciplineRows as $disc)
                        <tr>
                            <td class="px-2 py-0.5 font-medium text-slate-800 uppercase">{{ $disc['name'] }}</td>
                            <td class="p-0.5 text-center font-bold">{{ $disc['t1'] ?? '—' }}</td>
                            <td class="p-0.5 text-center font-bold">{{ $disc['t2'] ?? '—' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="p-2 text-center text-slate-400">No discipline elements recorded.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 7. Attendance & Remarks -->
        <div class="mt-3 grid grid-cols-2 gap-4 text-[11px]">
            <div>
                <span class="font-bold text-slate-800">Attendance:</span>
                <strong class="text-slate-900">{{ $attendanceDisplay ?? 'Not recorded' }}</strong>
            </div>
            <div>
                <span class="font-bold text-slate-800">Remarks:</span>
                <strong class="text-slate-900">{{ $promotionRemark ?? 'No remark recorded.' }}</strong>
            </div>
        </div>
        @if($remark && trim((string) $remark->principal_remarks) !== '')
        <div class="mt-1 text-[11px]">
            <span class="font-bold text-slate-800">Principal's Remark:</span>
            <span class="italic text-slate-800">"{{ $remark->principal_remarks }}"</span>
        </div>
        @endif

        <!-- 8. Date & Official Signatures Footer -->
        <div class="mt-8 pt-2 grid grid-cols-3 gap-6 text-[11px] items-end">
            <div class="font-bold text-slate-800">
                Date: <span class="font-semibold">{{ $reportDate ?? '—' }}</span>
            </div>
            <div class="text-center">
                <div class="h-10"></div>
                <div class="border-t border-slate-500 pt-1 font-bold text-slate-800">Class Teacher</div>
            </div>
            <div class="text-center">
                <div class="h-10 flex items-end justify-center gap-2 pb-1">
                    @if($school->school_stamp_path ?? null)
                        <img src="{{ asset($school->school_stamp_path) }}" alt="Stamp" class="h-10 object-contain">
                    @endif
                    @if($school->principal_signature_path ?? null)
                        <img src="{{ asset($school->principal_signature_path) }}" alt="Principal Signature" class="h-9 object-contain">
                    @endif
                    @if(!($school->school_stamp_path ?? null) && !($school->principal_signature_path ?? null))
                        <span class="text-[9px] text-slate-400 uppercase tracking-widest font-mono">[ Seal ]</span>
                    @endif
                </div>
                <div class="border-t border-slate-500 pt-1 font-bold text-slate-800">Principal</div>
            </div>
        </div>

    </div>
    @empty
    <div class="max-w-xl mx-auto bg-white p-10 rounded-2xl border border-slate-200 text-center text-slate-500 text-sm">
        No students found for the selected criteria.
    </div>
    @endforelse

</body>
</html>
