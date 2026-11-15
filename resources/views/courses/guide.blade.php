@extends('layouts.app')

@section('title', 'Online Courses & LMS Guide')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/courses.css') }}">
@endpush

@section('content')
<div class="content-wrapper">
    <div class="content">
        <div class="container-fluid pt-3">
            @include('courses._header', ['activeTab' => 'guide'])

            <div class="co-guide">
                <!-- 1. Build a course -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-hammer text-primary mr-1"></i> 1 · Build a course
                    </h5>
                    <div class="step">
                        <span class="n">1</span>
                        <div><b>Create it</b> from <i>Courses &rarr; New course</i>. It starts as a draft that nobody sees.</div>
                    </div>
                    <div class="step">
                        <span class="n">2</span>
                        <div><b>Add sections</b> (chapters) and <b>lessons</b>: a video (a YouTube or Vimeo link, or an upload up to 50 MB), notes written on the page, a PDF, or audio. Attach worksheets or slides to any lesson.</div>
                    </div>
                    <div class="step">
                        <span class="n">3</span>
                        <div><b>Drag</b> lessons to reorder them or move them between sections. Mark extra reading as <i>optional</i> — only <b>required</b> lessons count in a learner's %.</div>
                    </div>
                    <div class="step">
                        <span class="n">4</span>
                        <div><b>Choose the audience</b> (Audience &amp; settings tab): selected classes / sections, staff only, or the whole school. A Class 7 student never sees a Class 8 course.</div>
                    </div>
                    <div class="step">
                        <span class="n">5</span>
                        <div><b>Preview as learner</b>, then <b>Publish</b>. If something is missing (an empty section, a video with no link), the page tells you what.</div>
                    </div>
                </div>

                <!-- 1b. Tests, assignments and rules -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-tasks text-info mr-1"></i> 1b · Tests, assignments and rules
                    </h5>
                    <ul class="mb-2">
                        <li><b>Quiz lessons</b> use questions from your Online Exam question bank — every question type works. Pick them, auto-fill a few by subject and difficulty, quick-add a multiple-choice question, or let each attempt draw at random.</li>
                        <li>Set a <b>pass mark</b>, a <b>time limit</b> (the server keeps the clock — closing the page doesn't stop it), the number of <b>attempts</b>, and when learners may <b>see the answers</b>.</li>
                        <li>A <b>gate</b> quiz keeps the rest of the course locked until it is passed. A course can have one <b>final exam</b>: it opens once everything else is done, and passing it is needed to complete the course. Or switch the whole course to <b>in order</b>.</li>
                        <li><b>Assignments</b>: instructions, typed answers and/or files, marks with feedback, a pass mark and hand-ins again if needed. Paragraph answers and hand-ins wait in the <b>Marking Queue</b>.</li>
                        <li><b>Embedded activities</b> from Google Slides / Forms, H5P, Desmos, GeoGebra, PhET, Canva and similar sites.</li>
                        <li>Students never get a question that is on an online exam they have not sat yet, so a course quiz can't leak next week's paper.</li>
                    </ul>
                    <p class="co-hint mb-0">The course is complete when the required lessons are done (100% by default — change it in Audience &amp; settings), the final exam and gate quizzes are passed and required assignments are done. Learner Reports &rarr; <b>Assessment Analytics</b> shows scores, pass rates and which questions were hardest.</p>
                </div>

                <!-- 2. Get learners in -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-user-plus text-success mr-1"></i> 2 · Get learners in
                    </h5>
                    <p class="mb-2">Learners are your <b>students</b> (through the parent portal and app, as the child) and your <b>staff</b> (My Learning in this panel).</p>
                    <ul class="mb-2">
                        <li><b>They join themselves</b> from the catalogue, if the course is meant for them (can be switched off in Settings).</li>
                        <li><b>You enrol them</b> from the course's <i>Learners</i> tab: whole classes, sections, every student, or staff.</li>
                        <li><b>Required, with a due date</b>: "All teachers: Child Safety by 30 Nov". Late joiners can get "within 30 days of joining" instead.</li>
                        <li><b>Students who join a class later</b> are enrolled every night automatically, until you switch that off on the rule.</li>
                    </ul>
                    <p class="co-hint mb-0">Teaching outsiders? Admit them as students in a class such as "Public Courses" and choose that class as the audience. They use plan seats and appear in student reports like any student.</p>
                </div>

                <!-- 3. What is tracked -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-stopwatch text-warning mr-1"></i> 3 · What is tracked — honestly
                    </h5>
                    <ul class="mb-2">
                        <li><b>Time</b> counts only while the learner is really there: the page is visible and they did something in the last 2 minutes, or the video is playing. A tab left open overnight adds nothing.</li>
                        <li><b>Videos</b> complete when the learner has <i>played</i> enough of them (90% by default). Skipping ahead plays nothing, and re-watching the first minute ten times still counts once.</li>
                        <li><b>Notes and PDFs</b> need a minimum time on the page before <i>Mark complete</i> works.</li>
                        <li><b>One place at a time</b>: opening the course in a second tab or on a phone asks "Continue learning here?" — two tabs never double the time.</li>
                        <li>Learning days use the school's own clock, so a session at 11:30 pm counts for that day.</li>
                    </ul>
                    <p class="co-hint mb-0">Be honest with families: nothing stops someone filming a screen. The name watermark on videos and private, short-lived file links make sharing harder, not impossible.</p>
                </div>

                <!-- 4. Follow progress -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-chart-line text-indigo mr-1"></i> 4 · Follow progress
                    </h5>
                    <p class="mb-2">Every learner has exactly <b>one status</b>:</p>
                    <div class="d-flex flex-wrap mb-2" style="gap:6px">
                        <span class="co-pill is-green"><i class="fas fa-check-circle"></i> Completed</span>
                        <span class="co-pill is-gray"><i class="fas fa-hourglass-end"></i> Expired</span>
                        <span class="co-pill is-red"><i class="fas fa-exclamation-circle"></i> Overdue</span>
                        <span class="co-pill is-red"><i class="fas fa-exclamation-triangle"></i> At risk</span>
                        <span class="co-pill is-amber"><i class="fas fa-moon"></i> Inactive</span>
                        <span class="co-pill is-amber"><i class="fas fa-running"></i> Behind</span>
                        <span class="co-pill is-blue"><i class="fas fa-thumbs-up"></i> On track</span>
                        <span class="co-pill is-gray"><i class="fas fa-circle"></i> Not started</span>
                    </div>
                    <ul class="mb-0">
                        <li><b>Learner Reports &rarr; Learner Register</b>: one row per learner and course — progress, time, last active, current lesson, due date, status. Tick learners to set a due date, pause, unenrol or mark complete (with a reason).</li>
                        <li><b>Progress Matrix</b>: one course, every learner against every lesson.</li>
                        <li>Click a learner for the <b>learner card</b>: each lesson, watch %, first and last opened, and a timeline of what happened.</li>
                        <li>Parents see the same numbers for their child in the parent portal, so nobody argues about "62 %".</li>
                        <li>Excel and PDF for every view; save the filters you use often.</li>
                    </ul>
                </div>

                <!-- 5. Certificates -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-certificate text-danger mr-1"></i> 5 · Certificates
                    </h5>
                    <ul class="mb-2">
                        <li>When a learner completes a course they get a <b>certificate</b> with a number and a <b>QR code</b>. Anyone who scans it sees a page that says whether it is genuine — or <i>Revoked</i>.</li>
                        <li>Design it under <b>Course Certificates &rarr; Designs</b> in the same <b>Canvas Designer</b> as your other certificates, or start from Classic, Modern or Kids. Place the learner's name, course, date, score, hours, signatures and the QR from <i>Fields</i>.</li>
                        <li>On each course (Audience &amp; settings tab): switch certificates on or off, pick the design, give a <b>Distinction</b> certificate above a score, or <b>hold certificates for approval</b>.</li>
                        <li>Name spelt wrong? <b>Re-issue</b> it — same number, fresh name. Issued in error? <b>Revoke</b> it with a reason. Download many at once as a ZIP.</li>
                        <li>Learners download theirs from the course page (and can add it to LinkedIn); parents can too.</li>
                    </ul>
                    <p class="co-hint mb-0">A <b>live session</b> lesson points at a Live Class: joining it counts as done; otherwise learners press <i>Mark complete</i> once it has started.</p>
                </div>

                <!-- 6. Dashboard and reports -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-tachometer-alt text-primary mr-1"></i> 6 · Dashboard and reports
                    </h5>
                    <ul class="mb-0">
                        <li><b>Dashboard</b>: who learned this week, what needs attention, where learners stop.</li>
                        <li><b>At Risk &amp; Overdue</b>: tick learners and <b>send a reminder</b> — staff get it themselves, students' parents get it in the app (once a day at most).</li>
                        <li><b>Lesson Analytics</b>: per lesson, who opened and finished it, and a curve of where people stop watching a video.</li>
                        <li><b>Class-wise</b>: one class against every course. Class teachers see their own section across all courses.</li>
                        <li><b>Time &amp; Engagement</b>, <b>Instructors</b> (marking backlog) and <b>Staff Training</b> (required courses, overdue, hours this year).</li>
                        <li>A printable <b>learning transcript</b> from any learner card.</li>
                    </ul>
                </div>

                <!-- 7. Who can do what -->
                <div class="co-box">
                    <h5 class="mt-0 font-weight-bold text-dark">
                        <i class="fas fa-shield-alt text-secondary mr-1"></i> Who can do what
                    </h5>
                    <div class="co-kv"><span>School admin</span><span>Everything</span></div>
                    <div class="co-kv"><span>Teacher (instructor)</span><span>Builds and runs the courses they teach; sees their learners</span></div>
                    <div class="co-kv"><span>Any staff with "courses.view"</span><span>Learns in My Learning</span></div>
                    <div class="co-kv"><span>Setting prices</span><span>Only roles given "courses.pricing" (paid courses arrive in a later update)</span></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

