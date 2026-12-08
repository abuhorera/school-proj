@extends('layouts.app')

@section('title', 'Evaluate Script - ' . $session->title)

@section('content')
<div class="rounded-2xl overflow-hidden border border-slate-800 shadow-lg bg-slate-950">
    <!-- Top Dark Studio Bar -->
    <div class="px-4 py-3 bg-slate-900 border-b border-slate-800 flex flex-wrap items-center justify-between gap-4 text-white">
        <div class="flex items-center gap-3 min-w-0">
            <a href="{{ route('osm.evaluate') }}"
               class="w-9 h-9 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 flex items-center justify-center transition shrink-0"
               title="Back to Evaluate Queue">
                <i class="fa-solid fa-arrow-left text-xs"></i>
            </a>
            <div class="min-w-0">
                <h1 class="text-sm sm:text-base font-black text-white truncate">{{ $session->title }}</h1>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-300 mt-0.5">
                    @if($session->anonymous_mode)
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-400/30 font-extrabold text-[10px] uppercase">ANONYMOUS</span>
                        <strong class="text-white">{{ $paper->anonymous_code }}</strong>
                    @else
                        <strong class="text-white">{{ $paper->student?->first_name }} {{ $paper->student?->last_name }}</strong>
                        <span>&middot; Roll {{ $paper->student?->admission_number ?? '1' }}</span>
                    @endif
                    <span>&middot;</span>
                    <span class="px-2 py-0.5 rounded bg-slate-800 text-slate-200 font-semibold text-[10px]">{{ $paper->page_count }} page(s)</span>
                    <span class="px-2 py-0.5 rounded bg-sky-500/20 text-sky-300 font-bold text-[10px]">{{ $paper->status }}</span>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <div class="text-right">
                <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Time</div>
                <div class="text-sm font-black text-amber-400 font-mono" id="timerDisplay">00:00:00</div>
            </div>

            <div class="h-8 w-px bg-slate-800 hidden sm:block"></div>

            <div class="text-right">
                <div class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Total Score</div>
                <div class="text-base font-black text-emerald-400 font-mono">
                    <span id="currentTotalScore">{{ $paper->total_score }}</span> / {{ (int)$session->total_marks }}
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="openOsmModal('rejectModal')"
                        class="px-3.5 py-2 rounded-xl bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/40 text-rose-300 font-bold text-xs transition flex items-center space-x-1.5 cursor-pointer">
                    <i class="fa-solid fa-ban text-[11px]"></i>
                    <span>Reject / UFM</span>
                </button>
                <button type="button" onclick="document.getElementById('finishPaperForm').submit();"
                        class="px-4 py-2 rounded-xl font-bold text-xs text-white transition flex items-center space-x-1.5 hover:brightness-110 cursor-pointer"
                        style="background: linear-gradient(135deg, #059669 0%, #10b981 100%); box-shadow: 0 4px 12px -2px rgba(16, 185, 129, 0.4);">
                    <i class="fa-solid fa-circle-check text-[11px]"></i>
                    <span>Finish Paper</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Split Workspace: Canvas Left + Question Drawer Right -->
    <div class="grid grid-cols-1 lg:grid-cols-12" style="min-height: 80vh;">
        <!-- Left & Center: Canvas & Annotations Workbench -->
        <div class="lg:col-span-8 xl:col-span-9 flex flex-col border-b lg:border-b-0 lg:border-r border-slate-800" style="height: 82vh;">
            <!-- Annotation Toolbar -->
            <div class="px-4 py-2.5 bg-slate-800/95 border-b border-slate-700 flex flex-wrap items-center justify-between gap-2 text-xs">
                <!-- Page Nav -->
                <div class="inline-flex items-center rounded-xl bg-slate-900 border border-slate-700 overflow-hidden">
                    <button type="button" onclick="prevPage()" class="px-3 py-1.5 text-slate-200 hover:bg-slate-800 transition cursor-pointer">
                        <i class="fa-solid fa-chevron-left text-[11px]"></i>
                    </button>
                    <span class="px-3 py-1.5 text-slate-200 font-bold border-x border-slate-700">
                        Page <span id="currentPageNum">1</span> / <span id="totalPagesNum">{{ $paper->page_count }}</span>
                    </span>
                    <button type="button" onclick="nextPage()" class="px-3 py-1.5 text-slate-200 hover:bg-slate-800 transition cursor-pointer">
                        <i class="fa-solid fa-chevron-right text-[11px]"></i>
                    </button>
                </div>

                <!-- Annotation Tools -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button" data-tool="select" title="Select / Pan"
                            class="anno-tool active px-3 py-1.5 rounded-lg bg-slate-900 text-slate-200 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-arrow-pointer text-[11px]"></i>
                        <span class="hidden sm:inline">Select</span>
                    </button>
                    <button type="button" data-tool="tick" title="Stamp Green Tick (Correct)"
                            class="anno-tool px-3 py-1.5 rounded-lg bg-slate-900 text-emerald-400 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-check text-[11px]"></i>
                        <span>&check;</span>
                    </button>
                    <button type="button" data-tool="cross" title="Stamp Red Cross (Incorrect)"
                            class="anno-tool px-3 py-1.5 rounded-lg bg-slate-900 text-rose-400 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-xmark text-[11px]"></i>
                        <span>&cross;</span>
                    </button>
                    <button type="button" data-tool="pen" title="Red Pen Freehand"
                            class="anno-tool px-3 py-1.5 rounded-lg bg-slate-900 text-sky-400 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-pen text-[11px]"></i>
                        <span>Pen</span>
                    </button>
                    <button type="button" data-tool="highlight" title="Highlighter"
                            class="anno-tool px-3 py-1.5 rounded-lg bg-slate-900 text-amber-400 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-highlighter text-[11px]"></i>
                        <span>Highlight</span>
                    </button>
                    <button type="button" data-tool="underline" title="Underline"
                            class="anno-tool px-3 py-1.5 rounded-lg bg-slate-900 text-cyan-400 border border-slate-700 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-underline text-[11px]"></i>
                    </button>
                </div>

                <!-- Zoom & Clear -->
                <div class="inline-flex items-center gap-1.5">
                    <div class="inline-flex items-center rounded-xl bg-slate-900 border border-slate-700 overflow-hidden">
                        <button type="button" onclick="zoomIn()" class="px-2.5 py-1.5 text-slate-200 hover:bg-slate-800 transition cursor-pointer" title="Zoom In">
                            <i class="fa-solid fa-magnifying-glass-plus text-[11px]"></i>
                        </button>
                        <button type="button" onclick="zoomOut()" class="px-2.5 py-1.5 text-slate-200 hover:bg-slate-800 border-l border-slate-700 transition cursor-pointer" title="Zoom Out">
                            <i class="fa-solid fa-magnifying-glass-minus text-[11px]"></i>
                        </button>
                    </div>
                    <button type="button" onclick="clearCanvasAnnotations()"
                            class="px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-slate-700 border border-slate-700 text-slate-200 font-bold transition flex items-center space-x-1 cursor-pointer">
                        <i class="fa-solid fa-eraser text-[11px]"></i>
                        <span>Clear</span>
                    </button>
                </div>
            </div>

            <!-- Canvas Workspace Container -->
            <div class="flex-1 overflow-auto p-6 flex justify-center items-start bg-slate-900">
                <div id="paperSheetContainer" style="position: relative; width: 680px; min-height: 900px; background: #ffffff; box-shadow: 0 20px 40px rgba(0,0,0,0.45); border-radius: 6px; padding: 40px; color: #1e293b;">
                    <!-- Scanned Answer Sheet Header -->
                    <div class="border-b border-slate-200 pb-3 mb-4 flex justify-between text-slate-500 text-xs">
                        <div>
                            <strong class="text-slate-700">MultiSchool ERP &middot; On-Screen Marking System</strong><br>
                            Subject: {{ $session->subject?->name ?? 'English Core' }}
                        </div>
                        <div class="text-right">
                            Code: <strong class="text-slate-700">{{ $paper->anonymous_code }}</strong><br>
                            Page <span class="page-indicator">1</span> of {{ $paper->page_count }}
                        </div>
                    </div>

                    <!-- Handwritten / Printed Student Response Simulation -->
                    <div class="font-serif space-y-4" style="font-family: 'Georgia', serif; line-height: 1.8; font-size: 1.02rem;">
                        <h6 class="font-bold text-slate-900">Section A: Reading Comprehension</h6>
                        <p class="text-justify">
                            <em>Answer 1:</em> The author indicates that artificial intelligence and neural computing have shifted the paradigm of academic evaluations from mechanical assessments to conceptual mastery. By analyzing cognitive patterns, educational institutions can foster individual brilliance without bias.
                        </p>
                        <p class="text-justify">
                            <em>Answer 2:</em> Two primary advantages highlighted in paragraph 3 include:
                            <br>&nbsp;&nbsp;(a) Complete transparency and auditability of graded marks.
                            <br>&nbsp;&nbsp;(b) Real-time feedback mechanisms enabling remedial pedagogy.
                        </p>
                        <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-lg font-mono text-slate-800 text-sm">
                            // Q2 Invitation Letter Draft:<br>
                            The Principal, Staff and Students of Yug International School<br>
                            cordially invite you to the Annual Inter-School Science Fair on Nov 25, 2026.<br>
                            Venue: Main Auditorium &middot; Time: 10:00 AM &middot; RSVP: Admin Office
                        </div>
                    </div>

                    <!-- Interactive Annotation Overlay Canvas -->
                    <canvas id="markingCanvas" width="680" height="900" style="position: absolute; top: 0; left: 0; cursor: crosshair; z-index: 10;"></canvas>
                </div>
            </div>
        </div>

        <!-- Right Column: Question Palette & Scoring Drawer -->
        <div class="lg:col-span-4 xl:col-span-3 bg-white flex flex-col justify-between" style="height: 82vh;">
            <div class="flex flex-col flex-1 min-h-0">
                <div class="px-4 py-3.5 bg-slate-50 border-b border-slate-100">
                    <div class="flex items-center space-x-2">
                        <i class="fa-solid fa-table-cells text-blue-600 text-xs"></i>
                        <h2 class="text-xs font-black text-slate-800 uppercase tracking-wider">Question Palette</h2>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-0.5">Click any question to enter marks &amp; remarks.</p>
                </div>

                <!-- Questions Grid -->
                <div class="p-3 border-b border-slate-100 bg-white overflow-y-auto" style="max-height: 170px;">
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2">
                        @foreach($session->questions as $q)
                            @php
                                $score = $paper->scores->firstWhere('osm_question_id', $q->id);
                                $isMarked = $score && $score->is_checked;
                            @endphp
                            <button type="button"
                                    class="question-btn p-2 rounded-xl border text-center transition cursor-pointer {{ $isMarked ? 'bg-emerald-50 border-emerald-300 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:border-blue-300' }}"
                                    data-qid="{{ $q->id }}"
                                    data-label="{{ $q->question_label }}"
                                    data-max="{{ $q->max_marks }}"
                                    data-text="{{ $q->question_text }}"
                                    data-compulsory="{{ $q->is_compulsory ? '1' : '0' }}"
                                    data-awarded="{{ $score ? $score->marks_awarded : '0' }}"
                                    data-comment="{{ $score ? $score->comment : '' }}"
                                    onclick="selectQuestion(this)">
                                <strong class="block text-xs font-black">{{ $q->question_label }}</strong>
                                <span class="block text-[10px] font-bold opacity-80">
                                    {{ $isMarked ? $score->marks_awarded : '–' }}/{{ (int)$q->max_marks }}
                                </span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Active Question Scoring Form -->
                <div class="p-4 flex-1 overflow-y-auto">
                    <form id="scoreForm" action="{{ route('osm.evaluate.score', $paper->id) }}" method="POST" class="space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="question_id" id="formQuestionId" value="{{ $session->questions->first()?->id }}">

                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-lg bg-blue-600 text-white font-black text-xs" id="activeQLabel">
                                {{ $session->questions->first()?->question_label ?? 'Q1' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-slate-100 border border-slate-200 text-slate-600 font-bold text-[10px]" id="activeQCompulsory">Compulsory</span>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-600 leading-relaxed" id="activeQText">
                            {{ $session->questions->first()?->question_text ?? 'Evaluate answer.' }}
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">
                                Marks Awarded (Max <span id="activeQMax">{{ (int)($session->questions->first()?->max_marks ?? 10) }}</span>) <span class="text-rose-500">*</span>
                            </label>
                            <div class="flex items-center rounded-xl border border-slate-200 overflow-hidden bg-white focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/20">
                                <input type="number" step="0.5" min="0" max="100" name="marks_awarded" id="formMarksAwarded" required
                                       value="{{ $paper->scores->first()?->marks_awarded ?? 0 }}"
                                       class="w-full px-3.5 py-2.5 text-lg font-black text-blue-700 outline-none bg-transparent">
                                <span class="px-3.5 py-2.5 bg-slate-50 border-l border-slate-200 font-bold text-slate-500 whitespace-nowrap">
                                    / <span id="maxLabelSuffix">{{ (int)($session->questions->first()?->max_marks ?? 10) }}</span>
                                </span>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Examiner Remarks (optional)</label>
                            <textarea name="comment" id="formComment" rows="2" placeholder="Observation, rationale, or deductions..."
                                      class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:border-blue-400 focus:ring-2 focus:ring-blue-500/20 outline-none transition">{{ $paper->scores->first()?->comment ?? '' }}</textarea>
                        </div>

                        <button type="submit"
                                class="w-full py-2.5 px-4 rounded-xl font-bold text-white transition flex items-center justify-center space-x-1.5 hover:brightness-110 cursor-pointer"
                                style="background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%); box-shadow: 0 4px 12px -2px rgba(37, 99, 235, 0.35);">
                            <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                            <span>Save Marks &amp; Next</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 text-[11px] text-slate-500 flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-blue-500 mt-0.5 shrink-0"></i>
                <span>Marks are tallied live. Finish paper once all questions are marked.</span>
            </div>
        </div>
    </div>
</div>

<!-- Finish Paper Form -->
<form id="finishPaperForm" action="{{ route('osm.evaluate.finish', $paper->id) }}" method="POST" class="hidden">
    @csrf
    <input type="hidden" name="elapsed_seconds" id="finishElapsedSeconds" value="180">
</form>

<!-- Reject Paper Tailwind Modal -->
<div id="rejectModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" onclick="if(event.target===this) closeOsmModal('rejectModal')">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
        <div class="px-5 py-4 bg-rose-600 text-white flex items-center justify-between">
            <h3 class="text-sm font-black flex items-center space-x-2">
                <i class="fa-solid fa-ban"></i>
                <span>Reject Paper / Flag UFM</span>
            </h3>
            <button type="button" onclick="closeOsmModal('rejectModal')" class="text-white/80 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <form action="{{ route('osm.evaluate.reject', $paper->id) }}" method="POST" class="p-5 space-y-4 text-xs">
            @csrf
            <p class="text-slate-600 leading-relaxed">
                If this paper cannot be marked fairly, select the reason below. It will be escalated to the examination superintendent.
            </p>
            <div class="space-y-1.5">
                <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wider">Reason <span class="text-rose-500">*</span></label>
                <select name="reject_reason" required
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-rose-400 focus:ring-2 focus:ring-rose-500/20 outline-none">
                    <option value="Illegible / poor scan">Illegible / poor scan</option>
                    <option value="Wrong / missing pages">Wrong / missing pages</option>
                    <option value="Unfair means (UFM) suspected">Unfair means (UFM) suspected</option>
                    <option value="Mismatched student">Mismatched student</option>
                    <option value="Blank answer booklet">Blank answer booklet</option>
                    <option value="Other">Other violation</option>
                </select>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeOsmModal('rejectModal')" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 font-bold cursor-pointer">
                    Cancel
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold transition flex items-center space-x-1.5 cursor-pointer">
                    <i class="fa-solid fa-ban text-[11px]"></i>
                    <span>Reject Paper</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openOsmModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
    }

    function closeOsmModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
    }

    // Timer
    let secondsElapsed = {{ $paper->elapsed_seconds ?: 0 }};
    setInterval(function() {
        secondsElapsed++;
        let hrs = Math.floor(secondsElapsed / 3600).toString().padStart(2, '0');
        let mins = Math.floor((secondsElapsed % 3600) / 60).toString().padStart(2, '0');
        let secs = (secondsElapsed % 60).toString().padStart(2, '0');
        document.getElementById('timerDisplay').innerText = `${hrs}:${mins}:${secs}`;
        document.getElementById('finishElapsedSeconds').value = secondsElapsed;
    }, 1000);

    // Question Selection
    function selectQuestion(btn) {
        document.querySelectorAll('.question-btn').forEach(b => b.classList.remove('ring-2', 'ring-blue-500', 'shadow-sm'));
        btn.classList.add('ring-2', 'ring-blue-500', 'shadow-sm');

        document.getElementById('formQuestionId').value = btn.dataset.qid;
        document.getElementById('activeQLabel').innerText = btn.dataset.label;
        document.getElementById('activeQMax').innerText = btn.dataset.max;
        document.getElementById('maxLabelSuffix').innerText = btn.dataset.max;
        document.getElementById('activeQText').innerText = btn.dataset.text || 'No question description provided.';
        document.getElementById('formMarksAwarded').max = btn.dataset.max;
        document.getElementById('formMarksAwarded').value = btn.dataset.awarded || 0;
        document.getElementById('formComment').value = btn.dataset.comment || '';
        document.getElementById('activeQCompulsory').innerText = btn.dataset.compulsory === '1' ? 'Compulsory' : 'Optional';
    }

    // Page navigation
    let curPage = 1;
    const maxPage = {{ $paper->page_count }};
    function nextPage() {
        if (curPage < maxPage) {
            curPage++;
            updatePageDisplay();
        }
    }
    function prevPage() {
        if (curPage > 1) {
            curPage--;
            updatePageDisplay();
        }
    }
    function updatePageDisplay() {
        document.getElementById('currentPageNum').innerText = curPage;
        document.querySelectorAll('.page-indicator').forEach(el => el.innerText = curPage);
    }

    // Canvas Tools & Annotations
    const canvas = document.getElementById('markingCanvas');
    const ctx = canvas.getContext('2d');
    let currentTool = 'select';
    let isDrawing = false;
    let startX = 0, startY = 0;

    document.querySelectorAll('.anno-tool').forEach(b => {
        b.addEventListener('click', function() {
            document.querySelectorAll('.anno-tool').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            currentTool = this.dataset.tool;
        });
    });

    canvas.addEventListener('mousedown', function(e) {
        const rect = canvas.getBoundingClientRect();
        startX = e.clientX - rect.left;
        startY = e.clientY - rect.top;

        if (currentTool === 'tick') {
            drawTick(startX, startY);
        } else if (currentTool === 'cross') {
            drawCross(startX, startY);
        } else if (currentTool === 'pen' || currentTool === 'highlight' || currentTool === 'underline') {
            isDrawing = true;
            ctx.beginPath();
            ctx.moveTo(startX, startY);
        }
    });

    canvas.addEventListener('mousemove', function(e) {
        if (!isDrawing) return;
        const rect = canvas.getBoundingClientRect();
        const curX = e.clientX - rect.left;
        const curY = e.clientY - rect.top;

        if (currentTool === 'pen') {
            ctx.strokeStyle = '#dc2626';
            ctx.lineWidth = 2;
            ctx.lineTo(curX, curY);
            ctx.stroke();
        } else if (currentTool === 'highlight') {
            ctx.strokeStyle = 'rgba(250, 204, 21, 0.4)';
            ctx.lineWidth = 14;
            ctx.lineTo(curX, curY);
            ctx.stroke();
        } else if (currentTool === 'underline') {
            ctx.strokeStyle = '#dc2626';
            ctx.lineWidth = 2;
            ctx.lineTo(curX, curY);
            ctx.stroke();
        }
    });

    canvas.addEventListener('mouseup', function() {
        if (isDrawing) {
            isDrawing = false;
            ctx.closePath();
        }
    });

    function drawTick(x, y) {
        ctx.strokeStyle = '#16a34a';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(x - 10, y);
        ctx.lineTo(x, y + 10);
        ctx.lineTo(x + 18, y - 12);
        ctx.stroke();
    }

    function drawCross(x, y) {
        ctx.strokeStyle = '#dc2626';
        ctx.lineWidth = 3;
        ctx.beginPath();
        ctx.moveTo(x - 10, y - 10);
        ctx.lineTo(x + 10, y + 10);
        ctx.moveTo(x + 10, y - 10);
        ctx.lineTo(x - 10, y + 10);
        ctx.stroke();
    }

    function clearCanvasAnnotations() {
        if (confirm('Clear drawings on this page?')) {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }
    }

    // Zoom
    let zoomLevel = 1;
    function zoomIn() {
        zoomLevel += 0.1;
        document.getElementById('paperSheetContainer').style.transform = `scale(${zoomLevel})`;
        document.getElementById('paperSheetContainer').style.transformOrigin = 'top center';
    }
    function zoomOut() {
        if (zoomLevel > 0.6) {
            zoomLevel -= 0.1;
            document.getElementById('paperSheetContainer').style.transform = `scale(${zoomLevel})`;
            document.getElementById('paperSheetContainer').style.transformOrigin = 'top center';
        }
    }
</script>

<style>
    .anno-tool.active {
        background-color: #2563eb !important;
        border-color: #3b82f6 !important;
        color: #ffffff !important;
    }
</style>
@endsection
