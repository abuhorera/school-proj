@extends('layouts.app')

@section('title', 'Edit ' . $lab->name . ' - Labs')

@section('content')
<div class="px-4 py-3 space-y-6">
    @include('labs._header', [
        'title' => 'Edit ' . $lab->name,
        'subtitle' => 'Update lab configuration, personnel in-charge, and printable safety guidelines.',
        'hideSetupBtn' => true
    ])

    <div class="max-w-4xl mx-auto bg-white rounded-2xl border border-slate-100 shadow-xs overflow-hidden">
        <div class="px-6 py-4 bg-slate-50/70 border-b border-slate-100 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-sm">
                    <i class="fa-solid fa-pen-to-square"></i>
                </span>
                <h2 class="text-sm font-black text-slate-800">Lab Profile &amp; Safety Configuration</h2>
            </div>
            <a href="{{ route('labs.show', $lab->id) }}"
               class="px-3.5 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-700 transition inline-flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-left"></i> Back to Lab
            </a>
        </div>

        <form action="{{ route('labs.update', $lab->id) }}" method="POST" class="p-6 space-y-5 text-xs">
            @csrf
            @method('PUT')

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Lab Name <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name', $lab->name) }}" required
                       class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Lab Kind <span class="text-rose-500">*</span></label>
                    <select name="lab_kind" required
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        @foreach([
                            'physics' => 'Physics lab',
                            'chemistry' => 'Chemistry lab',
                            'biology' => 'Biology lab',
                            'science' => 'Science lab (combined)',
                            'computer' => 'Computer lab',
                            'language' => 'Language lab',
                            'maths' => 'Maths lab',
                            'geography' => 'Geography lab',
                            'atl' => 'Tinkering / robotics lab',
                            'home_science' => 'Home science lab',
                            'other' => 'Other lab'
                        ] as $k => $label)
                            <option value="{{ $k }}" {{ $lab->lab_kind === $k ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Linked Subjects</label>
                    <select name="subject_ids[]" multiple
                            class="w-full text-xs py-2 px-3 rounded-xl border border-slate-200 bg-slate-50 min-h-[84px] select2">
                        @php $currentSubIds = is_array($lab->subject_ids) ? $lab->subject_ids : []; @endphp
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}" {{ in_array($sub->id, $currentSubIds) ? 'selected' : '' }}>{{ $sub->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">In-Charge Teacher</label>
                    <select name="incharge_staff_id"
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <option value="">Not assigned</option>
                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}" {{ $lab->incharge_staff_id == $staff->id ? 'selected' : '' }}>
                                {{ $staff->first_name }} {{ $staff->last_name }} · {{ $staff->designation ?? 'Staff' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block font-bold text-slate-700 mb-1.5">Lab Assistant</label>
                    <select name="assistant_staff_id"
                            class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">
                        <option value="">Not assigned</option>
                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}" {{ $lab->assistant_staff_id == $staff->id ? 'selected' : '' }}>
                                {{ $staff->first_name }} {{ $staff->last_name }} · {{ $staff->designation ?? 'Staff' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Operational Notes</label>
                <textarea name="notes" rows="3" placeholder="Additional lab guidelines, equipment notes, room access details..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none">{{ old('notes', $lab->notes) }}</textarea>
            </div>

            <div>
                <label class="block font-bold text-slate-700 mb-1.5">Safety Rules (one rule per line)</label>
                <textarea name="safety_rules" rows="6" placeholder="Enter one rule per line..."
                          class="w-full text-xs py-2.5 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:outline-none font-mono">{{ old('safety_rules', $lab->safety_rules) }}</textarea>
                <p class="text-[11px] text-slate-400 mt-1">These rules populate the printable A4 safety poster for this laboratory.</p>
            </div>

            <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                <a href="{{ route('labs.show', $lab->id) }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700 transition">Cancel</a>
                <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white transition cursor-pointer hover:brightness-110"
                        style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%); box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);">
                    <i class="fa-solid fa-floppy-disk mr-1.5"></i> Save Changes
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
