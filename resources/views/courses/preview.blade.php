@extends('layouts.app')

@section('title', ($currentLesson ? $currentLesson->title . ' · ' : '') . $course->title . ' · Learner Player')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
<style>
    .co-player {
        display: flex;
        min-height: calc(100vh - 170px);
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        overflow: hidden;
        border: 1px solid #e2e8f0;
    }
    .co-side {
        width: 320px;
        flex-shrink: 0;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
    }
    .co-side .top {
        padding: 16px;
        border-bottom: 1px solid #e2e8f0;
        background: #fff;
    }
    .co-side .top a.back {
        font-size: 13px;
        color: #64748b;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 8px;
    }
    .co-side .top h6 {
        margin: 0;
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
    }
    .co-side .list {
        overflow-y: auto;
        flex: 1;
        padding: 12px 0;
    }
    .co-side .sec-t {
        padding: 8px 16px;
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 700;
        color: #64748b;
        background: #f1f5f9;
        margin-top: 6px;
    }
    .co-side .sec-t:first-child {
        margin-top: 0;
    }
    .co-side a.l {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 16px;
        font-size: 13px;
        color: #334155;
        text-decoration: none;
        border-left: 3px solid transparent;
        transition: background 0.15s;
    }
    .co-side a.l:hover {
        background: #e2e8f0;
    }
    .co-side a.l.on {
        background: #e0e7ff;
        border-left-color: #4f46e5;
        color: #4338ca;
        font-weight: 600;
    }
    .co-side a.l small {
        display: block;
        font-size: 11px;
        color: #64748b;
        font-weight: normal;
        margin-top: 2px;
    }
    .co-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        background: #fff;
        overflow-y: auto;
    }
    .co-main .bar {
        padding: 16px 24px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .co-main .bar h4 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
    }
    .co-main .bar small {
        color: #64748b;
        font-size: 12px;
    }
    .co-stage {
        flex: 1;
        padding: 30px;
        overflow-y: auto;
    }
    .co-article {
        max-width: 820px;
        margin: 0 auto;
        font-size: 15px;
        line-height: 1.7;
        color: #334155;
    }
    .co-foot {
        padding: 16px 24px;
        border-top: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .co-preview-banner {
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
        padding: 10px 18px;
        border-radius: 6px;
        margin-bottom: 16px;
        font-size: 13px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .co-preview-banner a {
        color: #b45309;
        font-weight: 600;
        text-decoration: underline;
    }
    .co-tick {
        width: 18px;
        height: 18px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .co-tick.is-done {
        background: #10b981;
        border-color: #10b981;
        color: #fff;
    }
    .co-tick.is-done::after {
        content: '✓';
        font-size: 11px;
    }
</style>
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            <div class="co-preview-banner">
                <div>
                    <i class="fas fa-eye mr-2"></i>
                    <b>Preview as learner.</b> This is what learners see. Nothing you do here affects grading.
                </div>
                <a href="{{ route('courses.edit', $course->id) }}?tab=curriculum">
                    <i class="fas fa-arrow-left mr-1"></i> Back to the builder
                </a>
            </div>

            <div class="co-player" id="coPlayer">
                <!-- Sidebar Curriculum Outline -->
                <aside class="co-side">
                    <div class="top">
                        <a class="back" href="{{ route('courses.edit', $course->id) }}?tab=curriculum">
                            <i class="fas fa-arrow-left"></i> Course page
                        </a>
                        <h6>{{ $course->title }}</h6>
                        <div class="small text-muted mt-1">
                            <i class="fas fa-layer-group mr-1"></i> {{ $course->category_name ?? 'General' }} · {{ ucfirst($course->level) }}
                        </div>
                    </div>
                    <div class="list">
                        @forelse($course->sections as $sec)
                            <div class="sec-t">{{ $sec->title }}</div>
                            @foreach($sec->lessons as $les)
                                <a class="l {{ ($currentLesson && $currentLesson->id == $les->id) ? 'on' : '' }}" href="{{ route('courses.preview', [$course->id, $les->id]) }}">
                                    <span class="co-tick {{ $les->is_preview ? 'is-done' : '' }}"></span>
                                    <span class="text-truncate">
                                        {{ $les->title }}
                                        <small>
                                            @if($les->type === 'video')
                                                <i class="fas fa-play-circle text-primary"></i> Video · {{ $les->duration_minutes }} min
                                            @elseif($les->type === 'pdf')
                                                <i class="fas fa-file-pdf text-danger"></i> PDF Document
                                            @elseif($les->type === 'quiz')
                                                <i class="fas fa-question-circle text-info"></i> Quiz ({{ $les->quizzes->count() }} questions)
                                            @elseif($les->type === 'assignment')
                                                <i class="fas fa-tasks text-warning"></i> Assignment Hand-in
                                            @elseif($les->type === 'live')
                                                <i class="fas fa-broadcast-tower text-success"></i> Live Session
                                            @else
                                                <i class="fas fa-file-alt text-secondary"></i> Notes / Article · {{ $les->duration_minutes }} min read
                                            @endif
                                        </small>
                                    </span>
                                </a>
                            @endforeach
                        @empty
                            <div class="p-3 text-muted small">No sections created yet.</div>
                        @endforelse
                    </div>
                </aside>

                <!-- Main Player Screen -->
                <section class="co-main">
                    @if($currentLesson)
                        <div class="bar">
                            <div>
                                <h4>{{ $currentLesson->title }}</h4>
                                <small>
                                    @if($currentLesson->type === 'video')
                                        <i class="fas fa-video mr-1"></i> Video lesson
                                    @elseif($currentLesson->type === 'pdf')
                                        <i class="fas fa-file-pdf mr-1 text-danger"></i> Document / PDF
                                    @elseif($currentLesson->type === 'quiz')
                                        <i class="fas fa-question-circle mr-1 text-info"></i> Interactive Assessment
                                    @elseif($currentLesson->type === 'assignment')
                                        <i class="fas fa-tasks mr-1 text-warning"></i> Practical Project / Hand-in
                                    @else
                                        <i class="fas fa-file-alt mr-1"></i> Notes & Reference Article
                                    @endif
                                    · {{ $currentLesson->duration_minutes }} minutes
                                </small>
                            </div>
                            <div class="d-flex align-items-center" style="gap:8px">
                                <span class="badge badge-light border px-2 py-1 text-muted" id="coLessonPill">
                                    <i class="fas fa-check-circle text-success mr-1"></i> Ready
                                </span>
                                <button class="btn btn-sm btn-outline-secondary" onclick="toggleFullScreen()" title="Full screen">
                                    <i class="fas fa-expand"></i>
                                </button>
                            </div>
                        </div>

                        <div class="co-stage">
                            @if($currentLesson->type === 'video')
                                <div class="embed-responsive embed-responsive-16by9 rounded shadow-sm mb-4" style="background:#0f172a; max-height:480px;">
                                    @if($currentLesson->video_url && Str::contains($currentLesson->video_url, ['youtube', 'youtu.be']))
                                        @php
                                            $vId = '';
                                            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $currentLesson->video_url, $m)) {
                                                $vId = $m[1];
                                            }
                                        @endphp
                                        <iframe class="embed-responsive-item" src="https://www.youtube.com/embed/{{ $vId }}?rel=0" allowfullscreen></iframe>
                                    @else
                                        <div class="d-flex flex-column align-items-center justify-content-center text-white h-100 p-5">
                                            <i class="fas fa-play-circle fa-4x mb-3 text-primary"></i>
                                            <h5>{{ $currentLesson->title }}</h5>
                                            <p class="text-muted small">Real playback tracked: requires 90% view time to mark as completed.</p>
                                        </div>
                                    @endif
                                </div>
                                @if($currentLesson->content)
                                    <article class="co-article">
                                        <div class="lead font-weight-bold mb-2">Lesson Notes</div>
                                        {!! nl2br(e($currentLesson->content)) !!}
                                    </article>
                                @endif
                            @elseif($currentLesson->type === 'pdf')
                                <div class="text-center p-5 bg-light rounded border mb-4">
                                    <i class="fas fa-file-pdf fa-4x text-danger mb-3"></i>
                                    <h5>{{ $currentLesson->title }}</h5>
                                    <p class="text-muted">Document reader preview mode.</p>
                                    @if($currentLesson->pdf_url)
                                        <a href="{{ $currentLesson->pdf_url }}" target="_blank" class="btn btn-outline-danger">
                                            <i class="fas fa-external-link-alt mr-1"></i> Open PDF Document
                                        </a>
                                    @endif
                                </div>
                                @if($currentLesson->content)
                                    <article class="co-article">
                                        {!! nl2br(e($currentLesson->content)) !!}
                                    </article>
                                @endif
                            @elseif($currentLesson->type === 'quiz')
                                <div class="co-article">
                                    <div class="card p-4 mb-4 border-0 shadow-sm" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h5 class="mb-0 text-dark font-weight-bold">Check-in Assessment</h5>
                                            <span class="badge badge-primary px-2 py-1">Pass score: {{ $currentLesson->pass_score }} / {{ $currentLesson->max_score }}</span>
                                        </div>
                                        <p class="text-muted small mb-4">Learners must answer correctly to unlock the next chapter.</p>
                                        
                                        @forelse($currentLesson->quizzes as $qIndex => $quiz)
                                            <div class="mb-4 pb-3 border-bottom">
                                                <div class="font-weight-bold mb-2 text-dark">{{ $qIndex + 1 }}. {{ $quiz->question }}</div>
                                                @if($quiz->options)
                                                    @foreach($quiz->options as $optKey => $optVal)
                                                        <div class="custom-control custom-radio mb-2">
                                                            <input type="radio" id="opt_{{ $quiz->id }}_{{ $optKey }}" name="quiz_{{ $quiz->id }}" class="custom-control-input">
                                                            <label class="custom-control-label" for="opt_{{ $quiz->id }}_{{ $optKey }}">{{ $optVal }}</label>
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        @empty
                                            <div class="text-muted">No quiz questions configured for this lesson.</div>
                                        @endforelse
                                    </div>
                                </div>
                            @elseif($currentLesson->type === 'assignment')
                                <div class="co-article">
                                    <div class="card p-4 mb-4 border-0 shadow-sm" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                                        <h5 class="font-weight-bold text-dark mb-2">
                                            <i class="fas fa-tasks text-warning mr-1"></i> Assignment Prompt
                                        </h5>
                                        <div class="p-3 bg-white rounded border mb-3 text-secondary">
                                            {{ $currentLesson->assignment_prompt ?: 'Submit your completed project file or explanation below.' }}
                                        </div>
                                        <div class="form-group">
                                            <label class="font-weight-bold small text-muted">Learner Submission Box</label>
                                            <textarea class="form-control" rows="5" placeholder="Enter your response, code snippet, or explanation here..."></textarea>
                                        </div>
                                        <button type="button" class="btn tpl-btn-primary btn-sm align-self-start">
                                            <i class="fas fa-paper-plane mr-1"></i> Submit for Teacher Marking
                                        </button>
                                    </div>
                                </div>
                            @else
                                <article class="co-article">
                                    {!! $currentLesson->content ? nl2br(e($currentLesson->content)) : '<p class="text-muted">Lesson notes will appear here once written.</p>' !!}
                                </article>
                            @endif
                        </div>

                        <div class="co-foot">
                            <div>
                                @if($prevLesson)
                                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('courses.preview', [$course->id, $prevLesson->id]) }}">
                                        <i class="fas fa-chevron-left mr-1"></i> Previous
                                    </a>
                                @endif
                            </div>
                            <div class="text-center small text-muted">
                                <span class="badge badge-light border text-success"><i class="fas fa-check mr-1"></i> Verified Content</span>
                            </div>
                            <div>
                                @if($nextLesson)
                                    <a class="btn tpl-btn-primary btn-sm" href="{{ route('courses.preview', [$course->id, $nextLesson->id]) }}">
                                        Next <i class="fas fa-chevron-right ml-1"></i>
                                    </a>
                                @else
                                    <a class="btn btn-success btn-sm" href="{{ route('courses.edit', $course->id) }}?tab=learners">
                                        <i class="fas fa-check-double mr-1"></i> Course Complete
                                    </a>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="p-5 text-center text-muted">
                            <i class="fas fa-chalkboard fa-3x mb-3 text-secondary"></i>
                            <h4>No lessons added to this course yet.</h4>
                            <p>Head to the Curriculum tab in Course Builder to create sections and lessons.</p>
                            <a href="{{ route('courses.edit', $course->id) }}?tab=curriculum" class="btn tpl-btn-primary">
                                Add Lessons Now
                            </a>
                        </div>
                    @endif
                </section>
            </div>
        </div>
    </div>
</div>

<script>
function toggleFullScreen() {
    var el = document.getElementById('coPlayer');
    if (!document.fullscreenElement) {
        el.requestFullscreen().catch(err => {
            alert(`Error attempting to enable full-screen mode: ${err.message}`);
        });
    } else {
        document.exitFullscreen();
    }
}
</script>
@endsection

