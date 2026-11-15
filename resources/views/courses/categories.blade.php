@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Course Categories · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'categories'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="co-grid">
                <!-- Left: Categories Management Table -->
                <div class="cr-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="font-weight-bold text-dark mb-0">Course Category Taxonomy</h6>
                        <span class="small text-muted">{{ $categories->count() }} categories</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table tpl-table cr-table">
                            <thead>
                                <tr>
                                    <th class="tpl-td-num">#</th>
                                    <th>Name</th>
                                    <th class="cr-num" style="width: 80px;">Order</th>
                                    <th>Shown</th>
                                    <th class="cr-num">Courses</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $index => $cat)
                                    <tr>
                                        <td class="tpl-td-num">{{ $index + 1 }}</td>
                                        <td colspan="3" class="p-1">
                                            <form action="{{ route('courses.categories.update', $cat->id) }}" method="POST" class="d-flex align-items-center gap-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="text" name="name" class="form-control form-control-sm font-weight-bold" value="{{ $cat->name }}" style="max-width: 260px;" required>
                                                <input type="number" name="sort" class="form-control form-control-sm text-center" value="{{ $cat->sort }}" style="width: 65px;">
                                                <div class="custom-control custom-switch ml-2">
                                                    <input type="checkbox" name="is_active" class="custom-control-input" id="sw_{{ $cat->id }}" value="1" {{ $cat->is_active ? 'checked' : '' }} onchange="this.form.submit()">
                                                    <label class="custom-control-label" for="sw_{{ $cat->id }}"></label>
                                                </div>
                                                <button type="submit" class="btn btn-xs btn-outline-primary" title="Save Changes">
                                                    <i class="fas fa-save"></i>
                                                </button>
                                            </form>
                                        </td>
                                        <td class="cr-num">
                                            <span class="badge badge-light border font-weight-bold">{{ $cat->courses_count }}</span>
                                        </td>
                                        <td class="text-right">
                                            @if($cat->courses_count == 0)
                                                <form action="{{ route('courses.categories.destroy', $cat->id) }}" method="POST" onsubmit="return confirm('Delete category?');" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-muted small" title="Cannot delete category while courses exist in it">In use</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="fas fa-folder fa-2x mb-2 text-muted"></i>
                                            <p class="mb-0">No course categories found.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right: Add Category Drawer -->
                <div>
                    <form action="{{ route('courses.categories.store') }}" method="POST" class="co-box">
                        @csrf
                        <h6 class="font-weight-bold text-dark mb-3">
                            <i class="fas fa-plus-circle text-primary mr-1"></i> Add a Category
                        </h6>
                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">Category Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Artificial Intelligence & Robotics" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">Display Sort Order</label>
                            <input type="number" name="sort" class="form-control" value="{{ $categories->count() + 1 }}">
                        </div>
                        <button type="submit" class="btn tpl-btn-primary btn-block font-weight-bold">
                            <i class="fas fa-plus mr-1"></i> Add Category
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

