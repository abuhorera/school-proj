@extends('layouts.app')

@section('title', 'Assign Subjects to Classes - MultiSchool ERP')

@section('content')
<div class="space-y-6">
    @include('academics.partials.subnav')

    @php
        $totalAssignedPairs = $classes->sum(fn ($c) => $c->classSubjects->pluck('subject_id')->unique()->count());
    @endphp

    <!-- Curriculum Configuration Banner -->
    <div class="relative overflow-hidden rounded-[22px] border border-indigo-200/90 bg-white shadow-[0_12px_32px_-12px_rgba(79,70,229,0.24)]">
        <img src="{{ asset('images/academics/curriculum-banner-waves.svg') }}" alt="" aria-hidden="true" class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover">

        <div class="relative z-10 px-5 py-5 sm:px-7 sm:py-5 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4 sm:gap-5 min-w-0">
                <!-- Glowing Curriculum Icon Tile -->
                <div class="relative shrink-0">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl shadow-[0_10px_26px_rgba(79,70,229,0.24)] bg-white">
                        <img src="{{ asset('images/academics/curriculum-icon.svg') }}" alt="Curriculum Configuration" class="w-full h-full rounded-2xl">
                    </div>
                    <span class="absolute -top-1.5 -right-1.5 min-w-[22px] h-5 px-1.5 rounded-full bg-indigo-600 text-white text-[10px] font-extrabold flex items-center justify-center ring-2 ring-white shadow-sm" title="{{ $classes->count() }} active classes">
                        {{ $classes->count() }}
                    </span>
                </div>

                <!-- Vertical Divider -->
                <div class="hidden sm:block w-px self-stretch my-1 bg-slate-200/80 shrink-0"></div>

                <!-- Title, Pills & Description -->
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center space-x-1.5 px-2.5 py-0.5 rounded-full bg-indigo-500/10 border border-indigo-500/20 text-indigo-700 text-[11px] font-bold">
                            <span class="w-2 h-2 rounded-full bg-indigo-500 shadow-[0_0_6px_rgba(99,102,241,0.75)]"></span>
                            <span>Curriculum Configuration</span>
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-sky-700 text-[11px] font-semibold">
                            {{ $subjects->count() }} Master Subjects • {{ $totalAssignedPairs }} Class Mappings
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <h3 class="text-lg sm:text-xl font-black tracking-tight text-slate-900">Which subjects are taught in each class?</h3>
                    </div>

                    <p class="text-xs text-slate-600 flex items-start gap-1.5 leading-relaxed max-w-2xl">
                        <svg class="w-3.5 h-3.5 text-indigo-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z" clip-rule="evenodd"/>
                        </svg>
                        <span>Define compulsory &amp; elective subjects per grade level. Preserves assigned teachers while syncing Timetable, Exams &amp; TC records.</span>
                    </p>
                </div>
            </div>

            <!-- Right Pill Actions -->
            <div class="shrink-0 flex flex-wrap items-center gap-2">
                <a href="{{ route('academics.subjects') }}" class="inline-flex items-center space-x-1.5 px-4 py-2 rounded-full bg-white/90 hover:bg-white border border-indigo-200 text-indigo-700 text-xs font-bold shadow-xs transition whitespace-nowrap">
                    <i class="fa-solid fa-book-bookmark text-[11px]"></i>
                    <span>Master Subjects</span>
                </a>
                <a href="{{ route('academics.assign-class-teacher') }}" class="inline-flex items-center space-x-2 px-5 py-2.5 rounded-full bg-indigo-600 hover:brightness-110 text-white text-xs font-bold transition whitespace-nowrap" style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); color: #ffffff; box-shadow: 0 8px 20px -4px rgba(79, 70, 229, 0.45);">
                    <i class="fa-solid fa-chalkboard-user text-xs"></i>
                    <span>Assign Teachers</span>
                    <i class="fa-solid fa-chevron-right text-[10px] opacity-90"></i>
                </a>
            </div>
        </div>
    </div>

    @if($errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
            <div class="font-bold"><i class="fa-solid fa-triangle-exclamation mr-1.5"></i>Could not save subject assignment:</div>
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if($classes->isEmpty() || $subjects->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center space-y-3 text-xs">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <h4 class="text-sm font-bold text-slate-900">
                {{ $classes->isEmpty() ? 'No Classes Configured Yet' : 'No Master Subjects Found' }}
            </h4>
            <p class="text-slate-500 max-w-md mx-auto">
                {{ $classes->isEmpty()
                    ? 'Create classes and sections first before assigning curriculum subjects.'
                    : 'Add master subjects (Compulsory / Elective) first so they can be mapped to classes.' }}
            </p>
            <div>
                <a href="{{ $classes->isEmpty() ? route('academics.classes') : route('academics.subjects') }}" class="inline-flex items-center space-x-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl transition">
                    <span>{{ $classes->isEmpty() ? 'Go to Classes' : 'Go to Master Subjects' }}</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
    @else
        <!-- Quick Filter Bar -->
        <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-3.5 flex flex-wrap items-center justify-between gap-3 text-xs">
            <div class="flex flex-wrap items-center gap-2.5 flex-1">
                <div class="relative min-w-[200px] flex-1 max-w-xs">
                    <i class="fa-solid fa-magnifying-glass text-slate-400 absolute left-3 top-2.5 text-[11px]"></i>
                    <input type="text" id="subjectSearchInput" oninput="filterCurriculumMatrix()" placeholder="Search subject name or code..." class="w-full pl-8 pr-3 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/30">
                </div>

                <select id="classFilterSelect" onchange="filterCurriculumMatrix()" class="bg-slate-50 border border-slate-200 rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">All Classes ({{ $classes->count() }})</option>
                    @foreach($classes as $cls)
                        <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                    @endforeach
                </select>

                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 font-semibold" id="typeFilterGroup">
                    <button type="button" onclick="setTypeFilter('all', this)" class="type-filter-btn px-2.5 py-1 rounded-md bg-white text-indigo-700 shadow-xs cursor-pointer">All</button>
                    <button type="button" onclick="setTypeFilter('compulsory', this)" class="type-filter-btn px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer">Compulsory</button>
                    <button type="button" onclick="setTypeFilter('elective', this)" class="type-filter-btn px-2.5 py-1 rounded-md text-slate-600 hover:text-slate-900 cursor-pointer">Elective</button>
                </div>
            </div>
            <div class="text-[11px] text-slate-500 flex items-center space-x-3">
                <span><i class="fa-solid fa-chalkboard-user text-emerald-600 mr-1"></i>Teacher already mapped</span>
            </div>
        </div>

        <!-- Class Cards Matrix -->
        <div class="space-y-4">
            @foreach($classes as $cls)
                @php
                    $assignedSubjectIds = $cls->classSubjects->pluck('subject_id')->unique()->toArray();
                    $teacherMappedSubjectIds = $cls->classSubjects
                        ->filter(fn ($cs) => !empty($cs->teacher_id))
                        ->pluck('subject_id')
                        ->unique()
                        ->toArray();
                @endphp
                <div class="class-matrix-card bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden" data-class-id="{{ $cls->id }}">
                    <form method="POST" action="{{ route('academics.assign-subjects.store') }}" onsubmit="return confirmTeacherImpact(this)">
                        @csrf
                        <input type="hidden" name="class_id" value="{{ $cls->id }}">

                        <div class="p-4 bg-slate-50/90 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="flex items-center space-x-3">
                                <span class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-xs shadow-xs" style="background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%); color: #ffffff;">
                                    {{ $cls->numeric_level ?? substr($cls->name, 0, 2) }}
                                </span>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="text-sm font-bold text-slate-900">{{ $cls->name }}</h4>
                                        <span class="assigned-counter px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-bold" data-total="{{ $subjects->count() }}">
                                            {{ count($assignedSubjectIds) }} / {{ $subjects->count() }} Assigned
                                        </span>
                                        <span class="unsaved-badge hidden px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">
                                            Unsaved changes
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        @if($cls->sections->isNotEmpty())
                                            Applies to all {{ $cls->sections->count() }} {{ Str::plural('Section', $cls->sections->count()) }} ({{ $cls->sections->pluck('name')->implode(', ') }})
                                        @else
                                            Class-level mapping (no sections configured yet)
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <select onchange="copySubjectsFrom(this, {{ $cls->id }})" class="bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px] text-slate-600 font-medium">
                                    <option value="">Copy from class...</option>
                                    @foreach($classes as $other)
                                        @if($other->id !== $cls->id)
                                            <option value="{{ $other->id }}">{{ $other->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                                <button type="button" onclick="toggleClassSubjects({{ $cls->id }}, true)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 font-semibold text-[11px] cursor-pointer">
                                    Select All
                                </button>
                                <button type="button" onclick="toggleClassSubjects({{ $cls->id }}, false)" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-semibold text-[11px] cursor-pointer">
                                    Clear
                                </button>
                                <button type="submit" class="px-4 py-1.5 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-xs transition flex items-center space-x-1.5 cursor-pointer">
                                    <i class="fa-solid fa-floppy-disk text-[11px]"></i>
                                    <span>Save {{ $cls->name }}</span>
                                </button>
                            </div>
                        </div>

                        <div class="p-4">
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-2.5">
                                @foreach($subjects as $sub)
                                    @php
                                        $isAssigned = in_array($sub->id, $assignedSubjectIds, true);
                                        $hasTeacher = in_array($sub->id, $teacherMappedSubjectIds, true);
                                        $subKind = $sub->is_elective ? 'elective' : 'compulsory';
                                    @endphp
                                    <label
                                        class="subject-tile flex items-start space-x-2 p-2.5 rounded-xl border cursor-pointer transition select-none {{ $isAssigned ? 'bg-indigo-50/70 border-indigo-300 text-indigo-950 font-semibold shadow-2xs' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}"
                                        data-name="{{ strtolower($sub->name . ' ' . ($sub->code ?? '')) }}"
                                        data-kind="{{ $subKind }}"
                                    >
                                        <input
                                            type="checkbox"
                                            name="subject_ids[]"
                                            value="{{ $sub->id }}"
                                            data-initial="{{ $isAssigned ? '1' : '0' }}"
                                            data-has-teacher="{{ $hasTeacher ? '1' : '0' }}"
                                            data-subject-name="{{ $sub->name }}"
                                            onchange="onSubjectToggle(this)"
                                            {{ $isAssigned ? 'checked' : '' }}
                                            class="subject-cb mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                        >
                                        <div class="min-w-0 flex-1 text-xs leading-tight">
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="font-semibold truncate">{{ $sub->name }}</span>
                                                @if($hasTeacher)
                                                    <i class="fa-solid fa-chalkboard-user text-emerald-600 text-[10px] shrink-0" title="Teacher assigned to this subject"></i>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1 mt-1 text-[10px] text-slate-400">
                                                @if($sub->code)
                                                    <span class="font-mono">{{ $sub->code }}</span>
                                                    <span>•</span>
                                                @endif
                                                <span class="{{ $sub->is_elective ? 'text-amber-700 font-bold' : '' }}">
                                                    {{ $sub->is_elective ? 'Elective' : ($sub->type ?: 'Compulsory') }}
                                                </span>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</div>

<script>
let activeTypeFilter = 'all';

function setTypeFilter(type, btn) {
    activeTypeFilter = type;
    document.querySelectorAll('.type-filter-btn').forEach(b => {
        b.classList.remove('bg-white', 'text-indigo-700', 'shadow-xs');
        b.classList.add('text-slate-600');
    });
    btn.classList.add('bg-white', 'text-indigo-700', 'shadow-xs');
    btn.classList.remove('text-slate-600');
    filterCurriculumMatrix();
}

function filterCurriculumMatrix() {
    const query = (document.getElementById('subjectSearchInput')?.value || '').trim().toLowerCase();
    const classId = document.getElementById('classFilterSelect')?.value || '';

    document.querySelectorAll('.class-matrix-card').forEach(card => {
        const matchesClass = !classId || card.dataset.classId === classId;
        card.classList.toggle('hidden', !matchesClass);

        card.querySelectorAll('.subject-tile').forEach(tile => {
            const matchesSearch = !query || (tile.dataset.name || '').includes(query);
            const matchesKind = activeTypeFilter === 'all' || tile.dataset.kind === activeTypeFilter;
            tile.classList.toggle('hidden', !(matchesSearch && matchesKind));
        });
    });
}

function updateCardMeta(card) {
    const checkboxes = card.querySelectorAll('.subject-cb');
    let checked = 0;
    let dirty = false;
    checkboxes.forEach(cb => {
        if (cb.checked) checked++;
        if ((cb.checked ? '1' : '0') !== cb.dataset.initial) dirty = true;
    });
    const counter = card.querySelector('.assigned-counter');
    if (counter) {
        counter.textContent = checked + ' / ' + counter.dataset.total + ' Assigned';
    }
    const unsaved = card.querySelector('.unsaved-badge');
    if (unsaved) {
        unsaved.classList.toggle('hidden', !dirty);
    }
}

function styleTile(cb) {
    const tile = cb.closest('.subject-tile');
    if (!tile) return;
    if (cb.checked) {
        tile.classList.add('bg-indigo-50/70', 'border-indigo-300', 'text-indigo-950', 'font-semibold', 'shadow-2xs');
        tile.classList.remove('bg-white', 'border-slate-200', 'text-slate-700', 'hover:bg-slate-50');
    } else {
        tile.classList.remove('bg-indigo-50/70', 'border-indigo-300', 'text-indigo-950', 'font-semibold', 'shadow-2xs');
        tile.classList.add('bg-white', 'border-slate-200', 'text-slate-700', 'hover:bg-slate-50');
    }
}

function onSubjectToggle(cb) {
    styleTile(cb);
    updateCardMeta(cb.closest('.class-matrix-card'));
}

function toggleClassSubjects(classId, state) {
    const card = document.querySelector('.class-matrix-card[data-class-id="' + classId + '"]');
    if (!card) return;
    card.querySelectorAll('.subject-tile:not(.hidden) .subject-cb').forEach(cb => {
        cb.checked = state;
        styleTile(cb);
    });
    updateCardMeta(card);
}

function copySubjectsFrom(selectEl, targetClassId) {
    const sourceClassId = selectEl.value;
    if (!sourceClassId) return;
    const sourceCard = document.querySelector('.class-matrix-card[data-class-id="' + sourceClassId + '"]');
    const targetCard = document.querySelector('.class-matrix-card[data-class-id="' + targetClassId + '"]');
    if (!sourceCard || !targetCard) return;

    const checkedIds = new Set();
    sourceCard.querySelectorAll('.subject-cb:checked').forEach(cb => checkedIds.add(cb.value));

    targetCard.querySelectorAll('.subject-cb').forEach(cb => {
        cb.checked = checkedIds.has(cb.value);
        styleTile(cb);
    });
    updateCardMeta(targetCard);
    selectEl.value = '';
}

function confirmTeacherImpact(form) {
    const removedWithTeacher = [];
    form.querySelectorAll('.subject-cb').forEach(cb => {
        if (!cb.checked && cb.dataset.initial === '1' && cb.dataset.hasTeacher === '1') {
            removedWithTeacher.push(cb.dataset.subjectName);
        }
    });
    if (removedWithTeacher.length > 0) {
        return confirm(
            'Removing ' + removedWithTeacher.join(', ') +
            ' will also clear its assigned subject-teacher mapping for this class. Continue?'
        );
    }
    return true;
}
</script>
@endsection
