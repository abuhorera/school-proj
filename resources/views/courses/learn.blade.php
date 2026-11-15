@extends('layouts.app')

@section('title', 'My Learning Portal · Online Courses & LMS')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
<style>
    .learn-header {
        background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
        color: #fff;
        padding: 32px 28px;
        border-radius: 12px;
        margin-bottom: 24px;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.2);
    }
    .learn-card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        transition: transform 0.2s, box-shadow 0.2s;
        background: #fff;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .learn-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0,0,0,0.06);
    }
    .learn-card-thumb {
        height: 140px;
        background: #1e293b;
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #94a3b8;
    }
    .learn-card-body {
        padding: 18px;
        flex: 1;
        display: flex;
        flex-direction: column;
    }
</style>
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'learn'])

            <!-- Hero Banner -->
            <div class="learn-header d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h2 class="font-weight-bold mb-1">Welcome to My Learning Portal</h2>
                    <p class="mb-0 opacity-90" style="font-size: 15px;">Pick up where you left off, expand your skills, and earn official school certificates.</p>
                </div>
                <div class="d-flex align-items-center gap-3 mt-3 mt-md-0">
                    <div class="text-center px-3 py-2 bg-white rounded text-dark shadow-sm">
                        <div class="h4 font-weight-bold mb-0 text-primary">{{ $enrolments->count() }}</div>
                        <small class="text-muted text-uppercase font-weight-bold" style="font-size: 10px;">My Courses</small>
                    </div>
                    <div class="text-center px-3 py-2 bg-white rounded text-dark shadow-sm">
                        <div class="h4 font-weight-bold mb-0 text-success">{{ $enrolments->where('status', 'completed')->count() }}</div>
                        <small class="text-muted text-uppercase font-weight-bold" style="font-size: 10px;">Completed</small>
                    </div>
                </div>
            </div>

            <!-- In Progress Courses -->
            <div class="mb-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-play-circle text-primary mr-2"></i> Continue Learning
                    </h5>
                    <span class="text-muted small">{{ $enrolments->count() }} enrolled courses</span>
                </div>

                <div class="row">
                    @forelse($enrolments as $e)
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="learn-card">
                                <div class="learn-card-thumb" style="background: linear-gradient(135deg, #1e293b 0%, #334155 100%);">
                                    @if($e->course->cover_image)
                                        <img src="{{ asset($e->course->cover_image) }}" alt="{{ $e->course->title }}" style="width:100%; height:100%; object-fit:cover;">
                                    @else
                                        <i class="fas fa-graduation-cap fa-3x text-light opacity-50"></i>
                                    @endif
                                    <span class="badge badge-primary position-absolute" style="top: 10px; right: 10px;">
                                        {{ ucfirst($e->status) }}
                                    </span>
                                </div>
                                <div class="learn-card-body">
                                    <div class="small text-muted mb-1 text-uppercase font-weight-bold" style="font-size: 11px;">
                                        {{ $e->course->category_name ?? 'General' }} · {{ ucfirst($e->course->level) }}
                                    </div>
                                    <h6 class="font-weight-bold text-dark mb-2">
                                        <a href="{{ route('courses.preview', $e->course_id) }}" class="text-dark text-decoration-none">
                                            {{ $e->course->title }}
                                        </a>
                                    </h6>
                                    <p class="text-muted small mb-3 flex-grow-1" style="line-height: 1.4;">
                                        {{ Str::limit($e->course->subtitle ?? 'Step-by-step curriculum with interactive quizzes and assignments.', 75) }}
                                    </p>

                                    <!-- Progress bar -->
                                    <div class="mb-3">
                                        <div class="d-flex justify-content-between text-muted small mb-1">
                                            <span>Progress</span>
                                            <span class="font-weight-bold text-dark">{{ round($e->progress_pct) }}%</span>
                                        </div>
                                        <div class="progress" style="height: 6px; border-radius: 4px;">
                                            <div class="progress-bar bg-success" role="progressbar" style="width: {{ $e->progress_pct }}%"></div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">
                                            <i class="fas fa-book-open mr-1"></i> {{ $e->completed_lessons_count }}/{{ $e->total_lessons_count ?: $e->course->lessons->count() }} lessons
                                        </small>
                                        <a href="{{ route('courses.preview', $e->course_id) }}" class="btn tpl-btn-primary btn-sm">
                                            Resume <i class="fas fa-chevron-right ml-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card p-5 text-center text-muted">
                                <i class="fas fa-book-reader fa-3x mb-3 text-secondary"></i>
                                <h5>You haven't enrolled in any courses yet.</h5>
                                <p>Browse the course catalog below to start your learning journey!</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- School Course Catalog -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="font-weight-bold text-dark mb-0">
                        <i class="fas fa-compass text-info mr-2"></i> Explore Course Catalog
                    </h5>
                    <a href="{{ route('courses.index') }}" class="small text-primary font-weight-bold">View all courses &rarr;</a>
                </div>

                <div class="row">
                    @forelse($catalog as $c)
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="learn-card">
                                <div class="learn-card-thumb" style="background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);">
                                    @if($c->cover_image)
                                        <img src="{{ asset($c->cover_image) }}" alt="{{ $c->title }}" style="width:100%; height:100%; object-fit:cover;">
                                    @else
                                        <i class="fas fa-chalkboard-teacher fa-3x text-light opacity-50"></i>
                                    @endif
                                    <span class="badge {{ $c->pricing_type === 'paid' ? 'badge-success' : 'badge-light' }} position-absolute" style="bottom: 10px; right: 10px;">
                                        {{ $c->pricing_type === 'paid' ? '₹' . number_format($c->price, 2) : 'Free' }}
                                    </span>
                                </div>
                                <div class="learn-card-body">
                                    <div class="small text-muted mb-1 text-uppercase font-weight-bold" style="font-size: 11px;">
                                        {{ $c->category_name ?? 'General' }} · {{ ucfirst($c->level) }}
                                    </div>
                                    <h6 class="font-weight-bold text-dark mb-2">
                                        {{ $c->title }}
                                    </h6>
                                    <p class="text-muted small mb-3 flex-grow-1" style="line-height: 1.4;">
                                        {{ Str::limit($c->subtitle ?? $c->description, 80) }}
                                    </p>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">
                                            <i class="fas fa-user-tie mr-1"></i> {{ $c->lead_instructor_name ?? 'Instructor' }}
                                        </small>
                                        <a href="{{ route('courses.preview', $c->id) }}" class="btn btn-outline-primary btn-sm">
                                            View Course
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <p class="text-muted">No published courses available in the catalog yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

