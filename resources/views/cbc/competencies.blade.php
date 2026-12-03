@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Core Competencies Master - CBC Academics')

@section('content')
<div class="space-y-6">
    @include('cbc.partials.subnav')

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

    <!-- Header & Action Row -->
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xs p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2">
                <span class="w-8 h-8 rounded-lg bg-violet-50 text-violet-600 flex items-center justify-center font-bold text-sm">
                    <i class="fa-solid fa-lightbulb"></i>
                </span>
                <h1 class="text-lg font-black text-slate-800">Core Competencies Master</h1>
            </div>
            <p class="text-xs text-slate-400 mt-1">21st-century foundational skills and observable behavioral indicators based on NEP 2020 & CBC benchmarks</p>
        </div>
        <div class="flex items-center space-x-2">
            {{--
              A "Reload 7 Defaults" button stood here, posting to cbc.competencies.seed.
              It ran CbcAcademicsSeeder, which also wrote invented rubric evaluations
              about real students. Removed with the seeder and the route.
            --}}
            <button onclick="openCompetencyModal()" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold transition flex items-center space-x-2 shadow-xs">
                <i class="fa-solid fa-plus"></i>
                <span>Add Competency</span>
            </button>
        </div>
    </div>

    <!-- Competencies Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($competencies as $comp)
        <div class="bg-white rounded-2xl border border-slate-100 shadow-xs hover:shadow-md transition p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-2 mb-3">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-violet-700 bg-violet-50 px-2.5 py-0.5 rounded-full border border-violet-100">
                        {{ $comp->category ?? 'Core Competency' }}
                    </span>
                    <div class="flex items-center">
                        <button type="button"
                                onclick="editCompetency(this.dataset)"
                                data-id="{{ $comp->id }}"
                                data-name="{{ $comp->name }}"
                                data-category="{{ $comp->category }}"
                                data-description="{{ $comp->description }}"
                                data-indicators="{{ is_array($comp->indicators) ? implode("
", $comp->indicators) : '' }}"
                                data-active="{{ $comp->is_active ? '1' : '0' }}"
                                class="text-slate-300 hover:text-violet-600 p-1 transition" title="Edit competency">
                            <i class="fa-solid fa-pen text-xs"></i>
                        </button>
                        <form action="{{ route('cbc.competencies.destroy', $comp->id) }}" method="POST"
                              onsubmit="return confirm('{{ $comp->observed_count > 0 ? $comp->observed_count . ' recorded student observation(s) will be deleted with this competency. Continue?' : 'Remove this competency?' }}')" class="inline">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-slate-300 hover:text-rose-500 p-1 transition" title="Delete Competency">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </form>
                    </div>
                </div>

                <h3 class="font-bold text-slate-800 text-sm mb-2 flex items-center space-x-2">
                    <i class="fa-solid fa-star text-amber-400 text-xs"></i>
                    <span>{{ $comp->name }}</span>
                </h3>

                @if($comp->description)
                <p class="text-xs text-slate-500 leading-relaxed mb-4">{{ $comp->description }}</p>
                @endif

                <!-- Observable Indicators -->
                <div class="space-y-1.5 pt-3 border-t border-slate-100">
                    <h4 class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Observable Behavioral Indicators</h4>
                    @if(is_array($comp->indicators) && count($comp->indicators) > 0)
                    <ul class="space-y-1.5 mt-2">
                        @foreach($comp->indicators as $indicator)
                        <li class="flex items-start space-x-2 text-xs text-slate-700">
                            <i class="fa-solid fa-check text-emerald-500 text-[10px] mt-1 shrink-0"></i>
                            <span class="text-[11px] leading-snug">{{ $indicator }}</span>
                        </li>
                        @endforeach
                    </ul>
                    @else
                    <p class="text-[11px] text-slate-400 italic">No specific indicators logged.</p>
                    @endif
                </div>
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-400">
                {{-- Was a green dot and "NEP 2020 Aligned" on every card: an alignment
                     claim about whatever the school typed, which nothing records. This
                     says how far the competency has actually been used instead. --}}
                <span class="flex items-center space-x-1">
                    <span class="w-2 h-2 rounded-full {{ $comp->observed_count > 0 ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                    <span>{{ $comp->observed_count > 0 ? $comp->observed_count . ' student(s) observed' : 'Not yet observed' }}</span>
                </span>
                @unless($comp->is_active)
                <span class="text-[10px] font-bold text-amber-700 bg-amber-50 px-1.5 py-0.5 rounded">Inactive</span>
                @endunless
            </div>
        </div>
        @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-100 shadow-xs p-12 text-center">
            <div class="w-16 h-16 rounded-2xl bg-violet-50 text-violet-500 flex items-center justify-center text-2xl mx-auto mb-3">
                <i class="fa-solid fa-lightbulb"></i>
            </div>
            <h3 class="font-bold text-slate-800 text-sm">No Competencies Defined</h3>
            <p class="text-xs text-slate-400 max-w-md mx-auto mt-1 mb-4">Add the competencies your school will observe, each with the behaviours a teacher can look for. These are what Part II of the printable progress card reports on.</p>
            <button onclick="openCompetencyModal()" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold shadow-xs">
                <i class="fa-solid fa-plus mr-1"></i> Add the First Competency
            </button>
        </div>
        @endforelse
    </div>
</div>

<!-- Modal: Add Core Competency -->
<div id="addCompetencyModal" class="hidden fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-100 shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <h3 id="competencyModalTitle" class="font-bold text-slate-800 text-sm">Add Core Competency</h3>
            <button onclick="closeCompetencyModal()" class="text-slate-400 hover:text-slate-600"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="competencyForm" action="{{ route('cbc.competencies.store') }}" method="POST" class="p-5 space-y-4">
            @csrf
            {{-- Set to PUT by editCompetency(); the form doubles as the edit form so
                 a competency's wording and indicators can be corrected after it is
                 created, which there was previously no screen for at all. --}}
            <input type="hidden" name="_method" id="competencyMethod" value="POST">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Competency Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" id="competencyName" required placeholder="e.g. Critical Thinking &amp; Problem Solving" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-violet-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Category / Domain</label>
                <input type="text" name="category" id="competencyCategory" placeholder="e.g. Cognitive Skills, Socio-Emotional, Digital Fluency" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-violet-500">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Description</label>
                <textarea name="description" id="competencyDescription" rows="2" placeholder="Brief definition of the competency..." class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-violet-500"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Observable Indicators (One per line)</label>
                <textarea name="indicators" id="competencyIndicators" rows="4" placeholder="Analyzes situations logically&#10;Identifies root causes&#10;Proposes innovative alternatives" class="w-full text-xs rounded-xl border border-slate-200 px-3 py-2 focus:ring-2 focus:ring-violet-500"></textarea>
                <span class="text-[10px] text-slate-400">Enter each indicator on a new line.</span>
            </div>
            <label id="competencyActiveRow" class="hidden items-center space-x-2 text-xs text-slate-700">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" id="competencyActive" value="1" class="rounded text-violet-600 focus:ring-violet-500">
                <span>Active — offered for observation on student profiles</span>
            </label>
            <div class="flex items-center justify-end space-x-2 pt-2 border-t border-slate-100">
                <button type="button" onclick="closeCompetencyModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-50">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 text-white rounded-xl text-xs font-bold shadow-xs">Save Competency</button>
            </div>
        </form>
    </div>
</div>

<script>
const competencyStoreUrl = "{{ route('cbc.competencies.store') }}";
const competencyUpdateBase = "{{ url('/school/cbc/competencies') }}";

function closeCompetencyModal() {
    document.getElementById('addCompetencyModal').classList.add('hidden');
}

function openCompetencyModal() {
    const form = document.getElementById('competencyForm');
    form.action = competencyStoreUrl;
    form.reset();
    document.getElementById('competencyMethod').value = 'POST';
    document.getElementById('competencyModalTitle').textContent = 'Add Core Competency';
    document.getElementById('competencyActiveRow').classList.add('hidden');
    document.getElementById('competencyActiveRow').classList.remove('flex');
    document.getElementById('addCompetencyModal').classList.remove('hidden');
}

function editCompetency(data) {
    const form = document.getElementById('competencyForm');
    form.action = competencyUpdateBase + '/' + data.id;
    document.getElementById('competencyMethod').value = 'PUT';
    document.getElementById('competencyModalTitle').textContent = 'Edit Core Competency';
    document.getElementById('competencyName').value = data.name || '';
    document.getElementById('competencyCategory').value = data.category || '';
    document.getElementById('competencyDescription').value = data.description || '';
    document.getElementById('competencyIndicators').value = data.indicators || '';
    document.getElementById('competencyActive').checked = data.active === '1';
    const row = document.getElementById('competencyActiveRow');
    row.classList.remove('hidden');
    row.classList.add('flex');
    document.getElementById('addCompetencyModal').classList.remove('hidden');
}
</script>
@endsection

