<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admit Card{{ count($cards) === 1 && $cards[0]['student'] ? ' - ' . $cards[0]['student']->full_name : 's - Batch Print' }}{{ $exam ? ' (' . $exam->name . ')' : '' }}</title>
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
            .admit-slip {
                box-shadow: none !important;
                border: 1.5px solid #1e293b !important;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .page-break-after {
                page-break-after: always;
                break-after: page;
            }
        }
        .slip-grid td, .slip-grid th {
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body class="bg-slate-100 p-4 md:p-6 font-sans antialiased text-slate-900">

@php
    $monogram = collect(preg_split('/\s+/', trim((string) ($school->name ?? ''))))
        ->filter()
        ->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))
        ->take(3)
        ->implode('');

    $accreditation = array_filter([
        ($compliance?->board) ? 'Affiliated to ' . $compliance->board : null,
        ($compliance?->affiliation_no) ? 'Affiliation No: ' . $compliance->affiliation_no : null,
    ]);

    $contactLine = implode(', ', array_filter([
        ($school->phone ?? null) ? 'Mob : ' . $school->phone : null,
        ($school->email ?? null) ? 'E-mail - ' . $school->email : null,
    ]));

    $startDateText = $exam?->start_date
        ? \Carbon\Carbon::parse($exam->start_date)->format('d/m/Y')
        : null;
@endphp

    <!-- Action Bar -->
    <div class="max-w-3xl mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 no-print">
        <a href="javascript:window.history.back()" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-lg text-xs font-semibold hover:bg-slate-50 transition flex items-center space-x-1.5">
            <i class="fa-solid fa-arrow-left"></i>
            <span>Back</span>
        </a>

        <div class="flex items-center space-x-2">
            <div class="inline-flex rounded-lg bg-white border border-slate-200 p-0.5 text-[11px] font-bold">
                <a href="{{ request()->fullUrlWithQuery(['format' => 'compact']) }}"
                   class="px-3 py-1 rounded-md transition {{ $format === 'compact' ? 'bg-purple-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                    Compact Slip (3 per A4)
                </a>
                <a href="{{ request()->fullUrlWithQuery(['format' => 'detailed']) }}"
                   class="px-3 py-1 rounded-md transition {{ $format === 'detailed' ? 'bg-purple-600 text-white' : 'text-slate-600 hover:bg-slate-50' }}">
                    Detailed Hall Ticket
                </a>
            </div>
            <button onclick="window.print()" class="px-5 py-2 bg-purple-700 hover:bg-purple-800 text-white rounded-xl text-xs font-bold shadow-md transition flex items-center space-x-2 cursor-pointer">
                <i class="fa-solid fa-print"></i>
                <span>Print Admit Card{{ count($cards) > 1 ? 's (' . count($cards) . ')' : '' }}</span>
            </button>
        </div>
    </div>

    @forelse($cards as $idx => $card)
        @php
            $cardStudent = $card['student'];
            $cardSchedules = $card['schedules'];
            $cardNo = $card['admitCardNo'];
            $classLabel = trim(
                ($cardStudent->latestEnrollment->schoolClass->name ?? '')
                . ($cardStudent->latestEnrollment->section ? ' - ' . $cardStudent->latestEnrollment->section->name : ''),
                ' -'
            );
        @endphp

        @if($format === 'compact')
            @php
                // Fit 3 compact slips cleanly per A4 page when batch printing
                $isThirdOnPage = (($idx + 1) % 3 === 0) && ($idx < count($cards) - 1);
            @endphp
            <div class="admit-slip max-w-3xl mx-auto bg-white border-2 border-slate-800 mb-4 shadow-sm {{ $isThirdOnPage ? 'page-break-after' : '' }}">
                <!-- Compact Header -->
                <div class="border-b border-slate-400 px-4 py-2 text-center relative">
                    @if($school->logo ?? null)
                        <img src="{{ asset($school->logo) }}" alt="" class="w-11 h-11 object-contain absolute left-4 top-2">
                    @endif
                    <h1 class="text-lg font-black text-slate-900 tracking-tight">{{ $school->name ?? '—' }}</h1>
                    @if($accreditation)
                        <p class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">{{ implode(' • ', $accreditation) }}</p>
                    @endif
                    @if($school->address ?? null)
                        <p class="text-[11px] font-bold text-slate-800">{{ $school->address }}</p>
                    @endif
                    @if($contactLine !== '')
                        <p class="text-[11px] font-semibold text-blue-800 underline">{{ $contactLine }}</p>
                    @endif
                    <div class="mt-1 text-base font-black tracking-wider text-slate-900 uppercase border-t border-slate-300 pt-0.5">
                        ADMIT CARD
                    </div>
                </div>

                <!-- Compact Candidate Details Grid (Exact IDPS Slip Structure) -->
                <table class="w-full slip-grid border-collapse text-xs">
                    <tbody>
                        <tr>
                            <td class="px-2.5 py-1 font-bold text-slate-700 w-[26%]"></td>
                            <td class="px-2.5 py-1 font-bold text-slate-900 w-[30%]"></td>
                            <td class="px-2.5 py-1 font-bold text-slate-800 w-[20%]">Admit Card NO:</td>
                            <td class="px-2.5 py-1 font-mono font-bold text-slate-900 w-[24%]">{{ $cardNo }}</td>
                        </tr>
                        <tr>
                            <td class="px-2.5 py-1 font-bold text-slate-800">Name of the student:</td>
                            <td class="px-2.5 py-1 font-bold text-slate-900">{{ $cardStudent->full_name }}</td>
                            <td class="px-2.5 py-1 font-bold text-slate-800">Student Id:</td>
                            <td class="px-2.5 py-1 font-mono font-bold text-slate-900">{{ $cardStudent->admission_number }}</td>
                        </tr>
                        <tr>
                            <td class="px-2.5 py-1 font-bold text-slate-800">Guardians Name:</td>
                            <td class="px-2.5 py-1 font-semibold text-slate-900">{{ $cardStudent->guardian->father_name ?? '—' }}</td>
                            <td class="px-2.5 py-1 font-bold text-slate-800">CLASS:</td>
                            <td class="px-2.5 py-1 font-bold text-slate-900">{{ $classLabel !== '' ? $classLabel : '—' }}</td>
                        </tr>
                        <tr>
                            <td class="px-2.5 py-1 font-bold text-slate-800">ROLL NO.:</td>
                            <td class="px-2.5 py-1 font-bold text-slate-900"><span>{{ $cardStudent->roll_number ?? '—' }}</span></td>
                            <td class="px-2.5 py-1 font-bold text-slate-800">Exam:</td>
                            <td class="px-2.5 py-1 font-semibold text-slate-900">{{ $exam ? $exam->name : '—' }}</td>
                        </tr>
                    </tbody>
                </table>

                <!-- Exam Permission & Notice Lines -->
                <div class="px-4 py-2 text-center border-b border-slate-300 text-[11.5px] font-bold text-slate-900 leading-snug">
                    <div>
                        Is allowed to appear for the <span class="underline">{{ $exam ? $exam->name : 'Examination' }}</span> examination{{ $startDateText ? ' commencing from the date ' . $startDateText : '' }}.
                    </div>
                    <div class="text-[11px] font-bold text-slate-800 mt-0.5">
                        N.B Keep this card safely and must bring to the exam venue on every exam date.
                    </div>
                </div>

                <!-- Compact Footer Signatories -->
                <div class="px-6 py-2 flex items-end justify-between text-[11px] font-extrabold text-slate-900 uppercase">
                    <div class="pt-5">EXAMINATION AUTHORITY</div>
                    <div class="text-right">
                        @if($school->school_stamp_path ?? null)
                            <img src="{{ asset($school->school_stamp_path) }}" alt="School Seal" class="h-8 ml-auto mb-0.5 object-contain">
                        @else
                            <div class="h-5"></div>
                        @endif
                        <div>SCHOOL SEAL</div>
                    </div>
                </div>
            </div>
        @else
            <!-- Detailed Hall Ticket Format (with Timetable & Photo) -->
            <div class="admit-slip max-w-3xl mx-auto bg-white p-7 rounded-2xl shadow-lg border border-slate-300 mb-6 {{ $idx < count($cards) - 1 ? 'page-break-after' : '' }}">
                <!-- Header -->
                <div class="border-b-2 border-slate-900 pb-4 text-center">
                    <div class="flex items-center justify-center space-x-3 mb-1.5">
                        <div class="w-14 h-14 rounded-full bg-purple-900 text-white flex items-center justify-center font-black text-xl shadow-xs overflow-hidden shrink-0">
                            @if($school->logo ?? null)
                                <img src="{{ asset($school->logo) }}" alt="" class="w-full h-full object-cover">
                            @else
                                {{ $monogram !== '' ? $monogram : '—' }}
                            @endif
                        </div>
                        <div>
                            <h1 class="text-xl font-black tracking-wide text-slate-900 uppercase">{{ $school->name ?? '—' }}</h1>
                            @if($accreditation)
                                <p class="text-[10px] font-bold text-slate-600 uppercase tracking-widest">{{ implode(' • ', $accreditation) }}</p>
                            @endif
                            @if($school->address ?? null || $school->phone ?? null)
                                <p class="text-[10px] text-slate-500">{{ implode(' • ', array_filter([$school->address ?? null, ($school->phone ?? null) ? 'Helpline: ' . $school->phone : null, $school->email ?? null])) }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="inline-block mt-1 px-4 py-0.5 bg-purple-900 text-white font-black text-[11px] uppercase tracking-widest rounded-full">
                        Examination Admit Card / Hall Ticket • {{ $exam ? $exam->name : 'Summative Assessment' }}
                    </div>
                </div>

                <!-- Candidate Particulars -->
                <div class="mt-5 flex items-start justify-between gap-4 p-4 bg-slate-50 rounded-xl border border-slate-200 text-xs">
                    <div class="grid grid-cols-2 gap-x-6 gap-y-1.5 flex-1">
                        <div><span class="text-slate-400 font-semibold">Candidate Name:</span> <strong class="text-slate-900 block text-sm">{{ $cardStudent->full_name }}</strong></div>
                        <div><span class="text-slate-400 font-semibold">Admit Card No:</span> <strong class="font-mono text-purple-700 block text-sm">{{ $cardNo }}</strong></div>
                        <div><span class="text-slate-400 font-semibold">Guardian's Name:</span> <strong>{{ $cardStudent->guardian->father_name ?? '—' }}</strong></div>
                        <div><span class="text-slate-400 font-semibold">Student Id:</span> <strong class="font-mono">{{ $cardStudent->admission_number }}</strong></div>
                        <div><span class="text-slate-400 font-semibold">Roll Number:</span> <strong><span>{{ $cardStudent->roll_number ?? '—' }}</span></strong></div>
                        <div><span class="text-slate-400 font-semibold">Class &amp; Section:</span> <strong>{{ $classLabel !== '' ? $classLabel : '—' }}</strong></div>
                        <div class="col-span-2"><span class="text-slate-400 font-semibold">Exam Center:</span> <strong>{{ $cardSchedules->firstWhere('exam_center', '!=', null)?->exam_center ?? $school->name ?? '—' }}</strong></div>
                    </div>

                    <div class="w-24 h-28 border-2 border-dashed border-slate-400 rounded-lg flex flex-col items-center justify-center text-slate-400 text-[10px] text-center p-1 bg-white shrink-0 overflow-hidden">
                        @if($cardStudent->photo ?? null)
                            <img src="{{ asset($cardStudent->photo) }}" alt="{{ $cardStudent->full_name }}" class="w-full h-full object-cover rounded">
                        @else
                            <i class="fa-regular fa-image text-2xl mb-1 text-slate-300"></i>
                            <span>Candidate Photo</span>
                        @endif
                    </div>
                </div>

                <!-- Examination Timetable Schedule -->
                <div class="mt-5">
                    <h4 class="text-xs font-black uppercase tracking-wider text-purple-900 mb-2 flex items-center space-x-1.5">
                        <i class="fa-solid fa-calendar-days"></i>
                        <span>Examination Papers Schedule</span>
                    </h4>
                    <table class="w-full text-left text-xs border border-slate-300">
                        <thead class="bg-slate-100 text-slate-700 font-bold border-b border-slate-300">
                            <tr>
                                <th class="p-2 border-r border-slate-300">#</th>
                                <th class="p-2 border-r border-slate-300">Subject Name</th>
                                <th class="p-2 border-r border-slate-300">Date</th>
                                <th class="p-2 border-r border-slate-300">Time Window</th>
                                <th class="p-2 border-r border-slate-300">Room No</th>
                                <th class="p-2 text-center">Invigilator Sign</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200">
                            @forelse($cardSchedules as $sIdx => $s)
                            <tr>
                                <td class="p-2 border-r border-slate-200 text-slate-500">{{ $sIdx + 1 }}</td>
                                <td class="p-2 border-r border-slate-200 font-bold text-slate-800">{{ $s->subject->name ?? 'Subject' }}</td>
                                <td class="p-2 border-r border-slate-200 text-slate-700 font-medium">{{ \Carbon\Carbon::parse($s->exam_date)->format('d-m-Y') }}</td>
                                <td class="p-2 border-r border-slate-200 text-slate-600">{{ $s->start_time && $s->end_time ? substr($s->start_time, 0, 5) . ' - ' . substr($s->end_time, 0, 5) : '—' }}</td>
                                <td class="p-2 border-r border-slate-200 font-medium text-slate-700">{{ $s->room_no ?: '—' }}</td>
                                <td class="p-2 border-r border-slate-200 text-center"></td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="p-4 text-center text-slate-400">No timetable papers assigned.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Rules & Instructions -->
                <div class="mt-5 p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-[10px] text-slate-600 space-y-1">
                    <strong class="text-slate-800 uppercase tracking-wider block text-[11px]">Instructions for Candidates:</strong>
                    <p>1. Candidates must arrive at the examination room at least 15 minutes prior to the commencement of the exam.</p>
                    <p>2. Possession of mobile phones, smartwatches, or programmable electronic devices is strictly prohibited inside the hall.</p>
                    <p>3. Keep this card safely and bring it to the exam venue on every examination date.</p>
                </div>

                <!-- Signatures Row -->
                <div class="mt-8 pt-3 border-t border-slate-200 grid grid-cols-3 gap-6 text-center text-xs items-end">
                    <div>
                        <div class="h-8"></div>
                        <div class="border-t border-slate-400 pt-1 font-bold text-slate-800">Student's Signature</div>
                    </div>
                    <div>
                        @if($school->school_stamp_path ?? null)
                            <img src="{{ asset($school->school_stamp_path) }}" alt="School Seal" class="h-10 mx-auto mb-1 object-contain">
                        @else
                            <div class="h-8"></div>
                        @endif
                        <div class="border-t border-slate-400 pt-1 font-bold text-slate-800">School Seal</div>
                    </div>
                    <div>
                        <div class="h-8"></div>
                        <div class="border-t border-slate-400 pt-1 font-bold text-slate-800">Examination Authority</div>
                    </div>
                </div>
            </div>
        @endif
    @empty
        <div class="max-w-xl mx-auto bg-white p-10 rounded-2xl border border-slate-200 text-center text-slate-500 text-sm">
            No students found for the selected criteria.
        </div>
    @endforelse

</body>
</html>
