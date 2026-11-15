@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Course Coupons & Discounts · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'coupons'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="co-grid">
                <!-- Left: Coupons Catalog Table -->
                <div class="cr-panel">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="font-weight-bold text-dark mb-0">Active &amp; Expired Promotional Codes</h6>
                        <span class="small text-muted">{{ $coupons->count() }} coupons configured</span>
                    </div>

                    <div class="table-responsive">
                        <table class="table tpl-table cr-table">
                            <thead>
                                <tr>
                                    <th class="tpl-td-num">#</th>
                                    <th>Code</th>
                                    <th>Discount</th>
                                    <th>Courses</th>
                                    <th>Valid Until</th>
                                    <th class="cr-num">Used</th>
                                    <th>Active</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($coupons as $index => $cp)
                                    <tr>
                                        <td class="tpl-td-num">{{ $index + 1 }}</td>
                                        <td>
                                            <span class="badge badge-light border font-monospace text-primary" style="font-size: 13px; font-weight: 700;">
                                                {{ $cp->code }}
                                            </span>
                                            @if($cp->note)
                                                <small class="d-block text-muted">{{ $cp->note }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="font-weight-bold text-success">
                                                {{ $cp->type === 'percent' ? $cp->value . '%' : '₹' . number_format($cp->value, 2) }}
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ !empty($cp->course_ids) ? count($cp->course_ids) . ' courses' : 'All courses' }}
                                            </small>
                                        </td>
                                        <td>
                                            <small class="text-muted">
                                                {{ $cp->ends_at ? \Carbon\Carbon::parse($cp->ends_at)->format('d M Y') : 'Always valid' }}
                                            </small>
                                        </td>
                                        <td class="cr-num">
                                            <span class="font-weight-bold">{{ $cp->used_count }}</span>
                                            <small class="text-muted">/ {{ $cp->max_uses ?: '∞' }}</small>
                                        </td>
                                        <td>
                                            <form action="{{ route('courses.coupons.toggle', $cp->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-xs {{ $cp->is_active ? 'btn-success' : 'btn-secondary' }}">
                                                    {{ $cp->is_active ? 'Active' : 'Disabled' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td class="text-right">
                                            <form action="{{ route('courses.coupons.destroy', $cp->id) }}" method="POST" onsubmit="return confirm('Delete this coupon code?');" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-outline-danger" title="Delete Coupon">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <i class="fas fa-tag fa-2x mb-2 text-muted"></i>
                                            <p class="mb-0">No discount coupons created yet.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Right: Create Coupon Drawer -->
                <div>
                    <form action="{{ route('courses.coupons.store') }}" method="POST" class="co-box">
                        @csrf
                        <h6 class="font-weight-bold text-dark mb-3">
                            <i class="fas fa-plus-circle text-primary mr-1"></i> New Coupon
                        </h6>

                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">Coupon Code <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. SUMMER2026" required value="{{ old('code') }}">
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Discount Type</label>
                                <select name="type" class="form-control">
                                    <option value="percent">Percentage (%)</option>
                                    <option value="flat">Fixed Amount (₹)</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Value <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="value" class="form-control" placeholder="20" required value="{{ old('value') }}">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">Applicable Courses</label>
                            <select name="course_ids[]" class="form-control select2" multiple>
                                @foreach($courses as $c)
                                    <option value="{{ $c->id }}">{{ $c->title }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Leave empty to apply to all paid courses.</small>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Starts At</label>
                                <input type="date" name="starts_at" class="form-control" value="{{ date('Y-m-d') }}">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Expires At</label>
                                <input type="date" name="ends_at" class="form-control">
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Max Redemptions</label>
                                <input type="number" min="1" name="max_uses" class="form-control" value="100">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Min Cart (₹)</label>
                                <input type="number" min="0" name="min_amount" class="form-control" value="0">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">Internal Note</label>
                            <input type="text" name="note" class="form-control" placeholder="e.g. 20% discount for annual day participants">
                        </div>

                        <button type="submit" class="btn tpl-btn-primary btn-block font-weight-bold">
                            <i class="fas fa-check mr-1"></i> Save Coupon Code
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

