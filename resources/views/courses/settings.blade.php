@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Course Settings & Configuration · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'settings'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <div class="row">
                <!-- 1. Completing Lessons & Pacing Rules -->
                <div class="col-lg-6 mb-4">
                    <form action="{{ route('courses.settings.save') }}" method="POST" class="co-box h-100">
                        @csrf
                        <div class="d-flex align-items-center mb-3">
                            <span class="tpl-ico is-blue mr-2"><i class="fas fa-user-clock"></i></span>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">Completing lessons &amp; Pacing</h6>
                                <small class="text-muted">Honest progress tracking metrics and at-risk triggers.</small>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Video Watch Required (%)</label>
                                <input type="number" name="watch_pct" class="form-control" value="{{ $settings['watch_pct'] ?? 90 }}" min="10" max="100">
                                <small class="text-muted">Prevents fast-forward skipping.</small>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Reading Speed (WPM)</label>
                                <input type="number" name="read_wpm" class="form-control" value="{{ $settings['read_wpm'] ?? 200 }}" min="50" max="500">
                                <small class="text-muted">Words per minute for articles.</small>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Inactive Threshold (Days)</label>
                                <input type="number" name="inactive_days" class="form-control" value="{{ $settings['inactive_days'] ?? 7 }}">
                                <small class="text-muted">Mark as inactive if not logged in.</small>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">At-Risk Inactivity (Days)</label>
                                <input type="number" name="at_risk_inactive_days" class="form-control" value="{{ $settings['at_risk_inactive_days'] ?? 14 }}">
                                <small class="text-muted">High alert in reports and dashboard.</small>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Behind Tolerance (Points)</label>
                                <input type="number" name="behind_points" class="form-control" value="{{ $settings['behind_points'] ?? 15 }}">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">At-Risk Tolerance (Points)</label>
                                <input type="number" name="at_risk_behind_points" class="form-control" value="{{ $settings['at_risk_behind_points'] ?? 30 }}">
                            </div>
                        </div>

                        <div class="custom-control custom-checkbox mb-4">
                            <input type="checkbox" name="allow_self_enrol" class="custom-control-input" id="cbSelfEnrol" value="1" {{ ($settings['allow_self_enrol'] ?? '1') == '1' ? 'checked' : '' }}>
                            <label class="custom-control-label small font-weight-bold" for="cbSelfEnrol">
                                Allow learners to self-enrol into eligible free courses from My Learning portal
                            </label>
                        </div>

                        <button type="submit" class="btn tpl-btn-primary font-weight-bold">
                            <i class="fas fa-save mr-1"></i> Save Tracking Settings
                        </button>
                    </form>
                </div>

                <!-- 2. Selling Paid Courses & General Ledger Integration -->
                <div class="col-lg-6 mb-4">
                    <form action="{{ route('courses.settings.save') }}" method="POST" class="co-box h-100">
                        @csrf
                        <div class="d-flex align-items-center mb-3">
                            <span class="tpl-ico is-green mr-2"><i class="fas fa-cash-register"></i></span>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">Selling Paid Courses &amp; Accounts</h6>
                                <small class="text-muted">Office cashier counter and General Ledger synchronization.</small>
                            </div>
                        </div>

                        <div class="form-row mb-3">
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Receipt Prefix</label>
                                <input type="text" name="receipt_prefix" class="form-control" value="{{ $settings['receipt_prefix'] ?? 'CRS-RCP' }}">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted font-weight-bold mb-1">Refund Window (Days)</label>
                                <input type="number" name="refund_window_days" class="form-control" value="{{ $settings['refund_window_days'] ?? 7 }}">
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">General Ledger Income Head</label>
                            <select name="income_head_id" class="form-control">
                                @foreach($incomeHeads as $ih)
                                    <option value="{{ $ih->id }}" {{ ($settings['income_head_id'] ?? '') == $ih->id ? 'selected' : '' }}>{{ $ih->name }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Course sales receipts are booked to this account.</small>
                        </div>

                        <div class="form-group mb-3">
                            <label class="small text-muted font-weight-bold mb-1">General Ledger Refund Expense Head</label>
                            <select name="refund_head_id" class="form-control">
                                @foreach($expenseHeads as $eh)
                                    <option value="{{ $eh->id }}" {{ ($settings['refund_head_id'] ?? '') == $eh->id ? 'selected' : '' }}>{{ $eh->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" name="post_to_accounts" class="custom-control-input" id="cbPostAcc" value="1" {{ ($settings['post_to_accounts'] ?? '1') == '1' ? 'checked' : '' }}>
                            <label class="custom-control-label small font-weight-bold" for="cbPostAcc">
                                Automatically post receipts into General Ledger Accounts
                            </label>
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                            <button type="submit" class="btn tpl-btn-primary font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Save Selling Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- 3. Notifications & Engagement Configuration -->
                <div class="col-12 mb-4">
                    <form action="{{ route('courses.settings.save') }}" method="POST" class="co-box" id="notifications">
                        @csrf
                        <div class="d-flex align-items-center mb-3">
                            <span class="tpl-ico is-amber mr-2"><i class="fas fa-bell"></i></span>
                            <div>
                                <h6 class="font-weight-bold text-dark mb-0">Automated LMS Notifications</h6>
                                <small class="text-muted">Triggers for WhatsApp, SMS, and portal bell alerts.</small>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="notify_enrolled" class="custom-control-input" id="swEnrol" value="1" {{ ($settings['notify_enrolled'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swEnrol">Enrolment welcome message</label>
                                </div>
                                <small class="text-muted d-block pl-4">Sent when student is enrolled.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="notify_drip" class="custom-control-input" id="swDrip" value="1" {{ ($settings['notify_drip'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swDrip">Section drip unlock alert</label>
                                </div>
                                <small class="text-muted d-block pl-4">Notifies when new modules unlock.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="notify_graded" class="custom-control-input" id="swGraded" value="1" {{ ($settings['notify_graded'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swGraded">Grading &amp; feedback notification</label>
                                </div>
                                <small class="text-muted d-block pl-4">Sent when teacher evaluates hand-in.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="notify_certificate" class="custom-control-input" id="swCert" value="1" {{ ($settings['notify_certificate'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swCert">Certificate ready download link</label>
                                </div>
                                <small class="text-muted d-block pl-4">Sent on course completion.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="notify_nudge" class="custom-control-input" id="swNudge" value="1" {{ ($settings['notify_nudge'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swNudge">Inactivity nudges</label>
                                </div>
                                <small class="text-muted d-block pl-4">Re-engage falling-behind students.</small>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="custom-control custom-switch">
                                    <input type="checkbox" name="qa_enabled" class="custom-control-input" id="swQA" value="1" {{ ($settings['qa_enabled'] ?? '1') == '1' ? 'checked' : '' }}>
                                    <label class="custom-control-label small font-weight-bold" for="swQA">Learner Q&amp;A discussions</label>
                                </div>
                                <small class="text-muted d-block pl-4">Enable classroom discussion threads.</small>
                            </div>
                        </div>

                        <div class="pt-3 border-top">
                            <button type="submit" class="btn tpl-btn-primary font-weight-bold">
                                <i class="fas fa-save mr-1"></i> Save Notification Preferences
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

