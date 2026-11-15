@extends('layouts.app')

@section('content')
<div class="content-wrapper">
    <div class="content p-4">
        @include('labs._header', [
            'title' => 'Edit ' . $lab->name,
            'subtitle' => 'Update lab configuration, personnel in-charge, and safety guidelines.',
            'hideSetupBtn' => true
        ])

        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="cr-panel">
                    <div class="cr-panel-head">
                        <h5 class="cr-panel-title">
                            <i class="fas fa-edit mr-2 text-warning"></i> Lab Profile Details
                        </h5>
                        <a href="{{ route('labs.show', $lab->id) }}" class="cr-btn">
                            <i class="fas fa-arrow-left"></i> Back to Lab
                        </a>
                    </div>

                    <form action="{{ route('labs.update', $lab->id) }}" method="POST" class="cr-panel-body">
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Lab Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name', $lab->name) }}" required>
                        </div>

                        <div class="form-row mb-3">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Kind <span class="text-danger">*</span></label>
                                <select name="lab_kind" class="form-control" required>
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
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Subjects</label>
                                <select name="subject_ids[]" class="form-control select2" multiple>
                                    @php $currentSubIds = is_array($lab->subject_ids) ? $lab->subject_ids : []; @endphp
                                    @foreach($subjects as $sub)
                                        <option value="{{ $sub->id }}" {{ in_array($sub->id, $currentSubIds) ? 'selected' : '' }}>{{ $sub->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">In-charge Teacher</label>
                                <select name="incharge_staff_id" class="form-control">
                                    <option value="">Not yet</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->id }}" {{ $lab->incharge_staff_id == $staff->id ? 'selected' : '' }}>
                                            {{ $staff->first_name }} {{ $staff->last_name }} &middot; {{ $staff->designation ?? 'Staff' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label class="font-weight-bold">Lab Assistant</label>
                                <select name="assistant_staff_id" class="form-control">
                                    <option value="">Not yet</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->id }}" {{ $lab->assistant_staff_id == $staff->id ? 'selected' : '' }}>
                                            {{ $staff->first_name }} {{ $staff->last_name }} &middot; {{ $staff->designation ?? 'Staff' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Notes</label>
                            <textarea name="notes" class="form-control" rows="3" placeholder="Additional lab guidelines, equipment notes, room access details…">{{ old('notes', $lab->notes) }}</textarea>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-weight-bold">Safety Rules (one rule per line)</label>
                            <textarea name="safety_rules" class="form-control" rows="6" placeholder="Enter one rule per line…">{{ old('safety_rules', $lab->safety_rules) }}</textarea>
                            <small class="text-muted">These will appear on the printable safety poster.</small>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('labs.show', $lab->id) }}" class="btn btn-light mr-2">Cancel</a>
                            <button type="submit" class="btn btn-solid">
                                <i class="fas fa-save mr-1"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

