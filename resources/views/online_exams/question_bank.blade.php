@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Question Bank Master - Online Examinations')

@section('content')
<div class="space-y-6">
    @include('online_exams.partials.subnav')

    <!-- Flash message alerts -->
    @if(session('success'))
    <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center justify-between text-xs">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-circle-check text-emerald-500 text-sm"></i>
            <span>{{ session('success') }}</span>
        </div>
        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700"><i class="fa-solid fa-xmark"></i></button>
    </div>
    @endif

    <!-- Header bar with Actions -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-database"></i>
                </span>
                <h1 class="text-lg font-black text-slate-800">Master Question Bank</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">Multi-format items repository: MCQs, True/False, Multiple Response & Descriptive problems</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="toggleAiQuestionPanel()" class="px-3.5 py-2 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-1.5 shadow-xs cursor-pointer">
                <i class="fa-solid fa-wand-magic-sparkles"></i>
                <span>AI Question Generator</span>
            </button>
            <a href="{{ route('online-exams.question-bank.bulk-upload') }}" class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition flex items-center space-x-1.5 border border-slate-200">
                <i class="fa-solid fa-file-import text-slate-500"></i>
                <span>Bulk Upload</span>
            </a>
            <a href="{{ route('online-exams.question-bank.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-xs">
                <i class="fa-solid fa-plus"></i>
                <span>Add New Question</span>
            </a>
        </div>
    </div>

    <!-- AI Question Bank Generator Panel (Topic or Chapter PDF/Image) -->
    <div id="aiQuestionGeneratorPanel" class="hidden rounded-2xl border border-indigo-200 bg-indigo-50/60 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center space-x-2.5">
                <span class="w-8 h-8 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-sm">
                    <i class="fa-solid fa-sparkles"></i>
                </span>
                <div>
                    <h2 class="text-xs font-extrabold text-indigo-950">AI Question Bank Generator (Gemini 3.5 Flash-Lite)</h2>
                    <p class="text-[11px] text-indigo-700">Generate MCQs or True/False questions from a topic or uploaded chapter PDF / worksheet image, then review before saving.</p>
                </div>
            </div>
            <button type="button" onclick="toggleAiQuestionPanel(false)" class="text-xs font-bold text-indigo-700 hover:text-indigo-950">Close</button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-6 gap-3">
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Class *</label>
                <select id="aiQbClass" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3 py-2">
                    @foreach($classes as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Subject *</label>
                <select id="aiQbSubject" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3 py-2">
                    @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Topic Tag</label>
                <select id="aiQbTopicId" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3 py-2">
                    <option value="">-- General --</option>
                    @foreach($topics as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Type</label>
                <select id="aiQbType" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3 py-2">
                    <option value="single_choice">Single Choice (MCQ)</option>
                    <option value="true_false">True / False</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Difficulty</label>
                <select id="aiQbDifficulty" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3 py-2">
                    <option value="Easy">Easy</option>
                    <option value="Medium" selected>Medium</option>
                    <option value="Hard">Hard</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Count</label>
                    <input type="number" id="aiQbCount" value="5" min="1" max="15" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-2.5 py-2">
                </div>
                <div>
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Marks</label>
                    <input type="number" id="aiQbMarks" value="1" min="0.5" step="0.5" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-2.5 py-2">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">
            <div class="md:col-span-2">
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Topic / Chapter Notes</label>
                <input type="text" id="aiQbPrompt" placeholder="e.g., Photosynthesis light & dark reactions, chlorophyll role" class="w-full text-xs bg-white rounded-xl border border-indigo-200 px-3.5 py-2.5">
            </div>
            <div>
                <label class="block text-[11px] font-bold text-slate-700 mb-1">Optional PDF / Image</label>
                <input type="file" id="aiQbSourceFile" accept=".pdf,.png,.jpg,.jpeg,.webp" class="w-full text-[11px] bg-white rounded-xl border border-indigo-200 px-2.5 py-2">
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2">
            <span id="aiQbStatus" class="text-xs font-semibold text-indigo-800"></span>
            <button type="button" id="aiQbGenerateBtn" onclick="generateAiQuestionsPreview()" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i> Generate Questions Preview
            </button>
        </div>

        <!-- Preview Container -->
        <div id="aiQbPreviewWrap" class="hidden space-y-3 pt-3 border-t border-indigo-200">
            <div class="flex items-center justify-between">
                <h3 class="text-xs font-extrabold text-indigo-950">Review Generated Questions (<span id="aiQbPreviewCount">0</span>)</h3>
                <button type="button" id="aiQbSaveBtn" onclick="saveSelectedAiQuestions()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Selected to Question Bank
                </button>
            </div>
            <div id="aiQbPreviewList" class="space-y-2.5"></div>
        </div>
    </div>

    <!-- Filter Toolbar -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-4">
        <form method="GET" action="{{ route('online-exams.question-bank') }}" class="grid grid-cols-1 sm:grid-cols-5 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Search Prompt / Tags</label>
                <input type="text" name="search" value="{{ $search }}" placeholder="Search questions..." class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Subject</label>
                <select name="subject_id" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Subjects</option>
                    @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" {{ $subjectId == $sub->id ? 'selected' : '' }}>{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Question Type</label>
                <select name="type" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Types</option>
                    <option value="single_choice" {{ $type == 'single_choice' ? 'selected' : '' }}>Single Choice (MCQ)</option>
                    <option value="true_false" {{ $type == 'true_false' ? 'selected' : '' }}>True / False</option>
                    <option value="multiple_choice" {{ $type == 'multiple_choice' ? 'selected' : '' }}>Multiple Response</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Difficulty</label>
                <select name="difficulty" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Levels</option>
                    <option value="Easy" {{ $difficulty == 'Easy' ? 'selected' : '' }}>Easy</option>
                    <option value="Medium" {{ $difficulty == 'Medium' ? 'selected' : '' }}>Medium</option>
                    <option value="Hard" {{ $difficulty == 'Hard' ? 'selected' : '' }}>Hard</option>
                </select>
            </div>
            <div>
                <button type="submit" class="w-full py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs transition flex items-center justify-center space-x-1.5 shadow-xs">
                    <i class="fa-solid fa-filter"></i>
                    <span>Filter Questions</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Questions Table (Matching Live Demo) -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <h3 class="font-bold text-slate-800 text-sm">Question Items Repository ({{ $questions->total() }})</h3>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-500 font-bold uppercase text-[10px] border-b border-slate-100">
                    <tr>
                        <th class="py-3 px-4">#</th>
                        <th class="py-3 px-4">Question Prompt</th>
                        <th class="py-3 px-4">Type</th>
                        <th class="py-3 px-4">Level</th>
                        <th class="py-3 px-4">Class</th>
                        <th class="py-3 px-4">Subject</th>
                        <th class="py-3 px-4">Topic / Chapter</th>
                        <th class="py-3 px-4">Marks</th>
                        <th class="py-3 px-4">Used</th>
                        <th class="py-3 px-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse($questions as $index => $q)
                    <tr class="hover:bg-slate-50/60 transition">
                        <td class="py-3 px-4 font-mono text-slate-400">{{ $index + 1 }}</td>
                        <td class="py-3 px-4 max-w-md">
                            <div class="font-bold text-slate-900 line-clamp-2 leading-relaxed">{{ $q->question }}</div>
                            @if(is_array($q->options))
                            <div class="flex items-center space-x-1.5 mt-1 text-[10px] text-slate-500">
                                <span class="bg-slate-100 px-1.5 py-0.5 rounded font-bold">{{ count($q->options) }} Choices</span>
                                @if(is_array($q->correct_answers) && count($q->correct_answers) > 0)
                                <span class="text-emerald-700 font-bold bg-emerald-50 px-1.5 py-0.5 rounded">Ans: {{ implode(', ', $q->correct_answers) }}</span>
                                @endif
                            </div>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700 uppercase font-mono">
                                {{ str_replace('_', ' ', $q->question_type) }}
                            </span>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $q->difficulty == 'Easy' ? 'bg-emerald-100 text-emerald-800' : ($q->difficulty == 'Hard' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ $q->difficulty }}
                            </span>
                        </td>
                        <td class="py-3 px-4 font-semibold text-slate-800">{{ $q->schoolClass->name ?? 'Class' }}</td>
                        <td class="py-3 px-4 font-semibold text-indigo-700">{{ $q->subject->name ?? 'Subject' }}</td>
                        <td class="py-3 px-4 text-[11px] text-slate-500">
                            {{ $q->topic->name ?? 'General' }}
                        </td>
                        <td class="py-3 px-4 font-bold text-slate-800">
                            {{ $q->marks }}
                            @if($q->negative_marks > 0)
                            <span class="text-[10px] text-rose-500 block">(-{{ $q->negative_marks }})</span>
                            @endif
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700">
                                {{ $q->exams_count }} papers
                            </span>
                        </td>
                        <td class="py-3 px-4 text-right">
                            <form action="{{ route('online-exams.question-bank.destroy', $q->id) }}" method="POST" onsubmit="return confirm('Remove question from master question bank?')" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-300 hover:text-rose-600 transition" title="Delete Question">
                                    <i class="fa-solid fa-trash-can text-xs"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="p-10 text-center text-slate-400">
                            <i class="fa-solid fa-database text-3xl text-slate-300 mb-2"></i>
                            <p class="text-sm font-semibold text-slate-600">No questions found in question bank.</p>
                            <a href="{{ route('online-exams.question-bank.create') }}" class="mt-3 inline-block px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs">
                                <i class="fa-solid fa-plus mr-1"></i> Add First Question
                            </a>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($questions->hasPages())
        <div class="p-4 border-t border-slate-100">
            {{ $questions->links() }}
        </div>
        @endif
    </div>
</div>

<script>
let aiGeneratedQuestions = [];

function toggleAiQuestionPanel(forceOpen) {
    const panel = document.getElementById('aiQuestionGeneratorPanel');
    if (!panel) return;
    const shouldOpen = typeof forceOpen === 'boolean' ? forceOpen : panel.classList.contains('hidden');
    panel.classList.toggle('hidden', !shouldOpen);
}

function escapeQbHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

async function generateAiQuestionsPreview() {
    const btn = document.getElementById('aiQbGenerateBtn');
    const statusEl = document.getElementById('aiQbStatus');
    const classSel = document.getElementById('aiQbClass');
    const subSel = document.getElementById('aiQbSubject');
    const fileInput = document.getElementById('aiQbSourceFile');

    const formData = new FormData();
    formData.append('topic', document.getElementById('aiQbPrompt').value.trim());
    formData.append('class_name', classSel && classSel.selectedIndex >= 0 ? classSel.options[classSel.selectedIndex].text : '');
    formData.append('subject_name', subSel && subSel.selectedIndex >= 0 ? subSel.options[subSel.selectedIndex].text : '');
    formData.append('question_type', document.getElementById('aiQbType').value);
    formData.append('difficulty', document.getElementById('aiQbDifficulty').value);
    formData.append('count', document.getElementById('aiQbCount').value);
    if (fileInput && fileInput.files && fileInput.files[0]) {
        formData.append('source_file', fileInput.files[0]);
    }

    btn.disabled = true;
    statusEl.textContent = 'Generating questions with Gemini 3.5 Flash-Lite...';
    statusEl.className = 'text-xs font-semibold text-indigo-800';

    try {
        const res = await fetch("{{ route('online-exams.question-bank.ai-generate') }}", {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        });
        const data = await res.json();
        if (res.ok && data.success) {
            aiGeneratedQuestions = data.questions || [];
            renderAiQuestionPreview();
            statusEl.textContent = `Generated ${aiGeneratedQuestions.length} question(s) via ${data.model || 'gemini-3.5-flash-lite'}.`;
            statusEl.className = 'text-xs font-semibold text-emerald-700';
        } else {
            statusEl.textContent = data.message || 'Failed to generate questions.';
            statusEl.className = 'text-xs font-semibold text-rose-600';
        }
    } catch (e) {
        statusEl.textContent = 'Network error while generating questions.';
        statusEl.className = 'text-xs font-semibold text-rose-600';
    } finally {
        btn.disabled = false;
    }
}

function renderAiQuestionPreview() {
    const wrap = document.getElementById('aiQbPreviewWrap');
    const list = document.getElementById('aiQbPreviewList');
    const countEl = document.getElementById('aiQbPreviewCount');
    if (!aiGeneratedQuestions.length) {
        wrap.classList.add('hidden');
        return;
    }
    wrap.classList.remove('hidden');
    countEl.textContent = aiGeneratedQuestions.length;
    list.innerHTML = aiGeneratedQuestions.map((q, idx) => {
        const opts = (q.options || []).map(o => `<span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 text-[11px]"><strong>${escapeQbHtml(o.key)}:</strong> ${escapeQbHtml(o.text)}</span>`).join(' ');
        return `
            <div class="bg-white rounded-xl border border-indigo-200 p-3.5 space-y-2">
                <div class="flex items-start justify-between gap-2">
                    <label class="flex items-start space-x-2 cursor-pointer flex-1">
                        <input type="checkbox" class="ai-qb-check mt-1 rounded text-indigo-600" data-index="${idx}" checked>
                        <span class="text-xs font-bold text-slate-900">${idx + 1}. ${escapeQbHtml(q.question)}</span>
                    </label>
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold shrink-0">Ans: ${escapeQbHtml(q.correct_answer)}</span>
                </div>
                <div class="flex flex-wrap gap-1.5 pl-6">${opts}</div>
                ${q.explanation ? `<div class="text-[11px] text-slate-500 pl-6"><em>Explanation:</em> ${escapeQbHtml(q.explanation)}</div>` : ''}
            </div>
        `;
    }).join('');
}

async function saveSelectedAiQuestions() {
    const selected = [];
    document.querySelectorAll('.ai-qb-check:checked').forEach(cb => {
        const q = aiGeneratedQuestions[Number(cb.dataset.index)];
        if (q) selected.push(q);
    });
    const statusEl = document.getElementById('aiQbStatus');
    if (!selected.length) {
        statusEl.textContent = 'Select at least one question to save.';
        statusEl.className = 'text-xs font-semibold text-rose-600';
        return;
    }

    const saveBtn = document.getElementById('aiQbSaveBtn');
    saveBtn.disabled = true;

    try {
        const res = await fetch("{{ route('online-exams.question-bank.ai-store-batch') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                school_class_id: Number(document.getElementById('aiQbClass').value),
                subject_id: Number(document.getElementById('aiQbSubject').value),
                question_topic_id: document.getElementById('aiQbTopicId').value ? Number(document.getElementById('aiQbTopicId').value) : null,
                question_type: document.getElementById('aiQbType').value,
                difficulty: document.getElementById('aiQbDifficulty').value,
                marks: Number(document.getElementById('aiQbMarks').value || 1),
                questions: selected
            })
        });
        const data = await res.json();
        if (res.ok && data.success) {
            window.location.href = data.redirect_url || "{{ route('online-exams.question-bank') }}";
        } else {
            statusEl.textContent = data.message || 'Could not save questions.';
            statusEl.className = 'text-xs font-semibold text-rose-600';
            saveBtn.disabled = false;
        }
    } catch (e) {
        statusEl.textContent = 'Network error while saving questions.';
        statusEl.className = 'text-xs font-semibold text-rose-600';
        saveBtn.disabled = false;
    }
}
</script>
@endsection

