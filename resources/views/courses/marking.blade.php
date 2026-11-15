@extends('layouts.app')
@section('flash_success_handled', '1')

@section('title', 'Marking Queue · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'marking'])

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                </div>
            @endif

            <form class="mb-3" method="GET" action="{{ route('courses.marking') }}" style="max-width:360px">
                <select aria-label="Course" class="form-control form-control-sm" name="course" onchange="this.form.submit()">
                    <option value="">All my courses</option>
                    @foreach(\App\Models\Course::orderBy('title')->get() as $c)
                        <option value="{{ $c->id }}" {{ request('course') == $c->id ? 'selected' : '' }}>{{ $c->title }}</option>
                    @endforeach
                </select>
            </form>

            <div class="cr-stats">
                <div class="cr-stat">
                    <span class="tpl-ico is-green"><i class="fas fa-pen"></i></span>
                    <div>
                        <div class="cr-stat-val">0</div>
                        <div class="cr-stat-lbl">quiz answers to mark</div>
                    </div>
                </div>
                <div class="cr-stat">
                    <span class="tpl-ico is-amber"><i class="fas fa-tasks"></i></span>
                    <div>
                        <div class="cr-stat-val">{{ $submissions->count() }}</div>
                        <div class="cr-stat-lbl">hand-ins to mark</div>
                    </div>
                </div>
            </div>

            <div class="co-grid">
                <div>
                    <h6 class="text-uppercase co-muted font-weight-bold small mb-3">Quiz review</h6>
                    <div class="card p-4 text-center text-muted" style="border: 1px dashed #cbd5e1; border-radius: 8px;">
                        <i class="fas fa-check-double fa-2x text-success mb-2"></i>
                        <p class="mb-0">No short-answer or open questions awaiting review. Quizzes are automatically graded.</p>
                    </div>
                </div>

                <div>
                    <h6 class="text-uppercase co-muted font-weight-bold small mb-3">Assignment hand-ins</h6>
                    @forelse($submissions as $sub)
                        <div class="co-mark mb-3">
                            <div class="who">
                                <b class="text-dark">
                                    {{ $sub->learner_name }}
                                    @if($sub->enrolment && $sub->enrolment->student && $sub->enrolment->student->schoolClass)
                                        · Class {{ $sub->enrolment->student->schoolClass->name }} ({{ $sub->enrolment->student->section->name ?? 'A' }})
                                    @endif
                                </b>
                                · {{ $sub->course->title ?? 'Course' }}
                                · {{ $sub->lesson->title ?? 'Mini project / hand-in' }}
                                · {{ $sub->submitted_at ? $sub->submitted_at->diffForHumans() : 'recently' }}
                            </div>
                            <div class="answer" style="white-space: pre-wrap; font-family: monospace; background: #f8fafc; padding: 12px; border-radius: 6px; border: 1px solid #e2e8f0; margin: 8px 0;">{{ $sub->assignment_answer ?: 'No text submitted.' }}</div>
                            <form action="{{ route('courses.marking.grade', $sub->id) }}" class="form-row align-items-end mt-2" method="POST">
                                @csrf
                                <div class="col-sm-4 mb-1">
                                    <label class="small mb-0">Marks (of {{ $sub->lesson->max_score ?? 10 }}{{ $sub->lesson->pass_score ? ', pass ' . $sub->lesson->pass_score : '' }})</label>
                                    <input class="form-control form-control-sm" max="{{ $sub->lesson->max_score ?? 10 }}" min="0" name="marks" required step="0.25" type="number" placeholder="Marks" value="{{ old('marks') }}">
                                </div>
                                <div class="col-sm-6 mb-1">
                                    <label class="small mb-0">Feedback</label>
                                    <input class="form-control form-control-sm" maxlength="4000" name="feedback" type="text" placeholder="Add helpful feedback for the learner">
                                </div>
                                <div class="col-sm-2 mb-1">
                                    <button type="submit" class="btn tpl-btn-primary btn-sm btn-block">Mark</button>
                                </div>
                            </form>
                        </div>
                    @empty
                        <div class="card p-4 text-center text-muted" style="border: 1px dashed #cbd5e1; border-radius: 8px;">
                            <i class="fas fa-inbox fa-2x text-muted mb-2"></i>
                            <p class="mb-0">All caught up! No student assignment hand-ins are waiting for evaluation.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

