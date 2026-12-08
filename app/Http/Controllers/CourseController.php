<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseCategory;
use App\Models\CourseSection;
use App\Models\CourseLesson;
use App\Models\CourseQuiz;
use App\Models\CourseEnrolment;
use App\Models\CourseLessonProgress;
use App\Models\CourseCertificate;
use App\Models\CourseOrder;
use App\Models\CourseCoupon;
use App\Models\CourseDiscussion;
use App\Models\CourseSetting;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Staff;
use App\Models\BankAccount;
use App\Models\Income;
use App\Models\Expense;
use App\Models\IncomeHead;
use App\Models\ExpenseHead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CourseController extends Controller
{
    /**
     * 1. Courses Dashboard
     */
    public function dashboard(Request $request)
    {
        $courses = Course::with(['category', 'leadInstructor', 'enrolments'])->get();
        $totalEnrolments = CourseEnrolment::count();
        $completedEnrolments = CourseEnrolment::where('status', 'completed')->count();
        // These used to fall back to invented figures when the query returned nothing
        // (forty enrolments, twenty-six certificates, six hours of learning), so a school
        // with no course activity was shown a busy month. Zero is the honest answer.
        $activeLearnersWeek = CourseEnrolment::where('last_active_at', '>=', now()->subDays(7))->count();
        $enrolledMonth = CourseEnrolment::where('created_at', '>=', now()->startOfMonth())->count();
        $completedMonth = CourseEnrolment::where('completed_at', '>=', now()->startOfMonth())->count();
        $certificatesIssued = CourseCertificate::where('status', 'issued')->count();
        $totalHoursLearned = round(CourseEnrolment::sum('time_spent_seconds') / 3600, 1);
        // Share of all enrolments that have been completed; null while there are none.
        $completionRate = $totalEnrolments > 0 ? round(($completedEnrolments / $totalEnrolments) * 100) : null;
        $revenueMonth = (float) CourseOrder::where('status', 'paid')->whereDate('paid_on', '>=', now()->startOfMonth())->sum('amount');
        // The "n paid, x refunded" line under it used to be the fixed text "0 paid - 0 refunded".
        $paidOrdersMonth = CourseOrder::where('status', 'paid')->whereDate('paid_on', '>=', now()->startOfMonth())->count();
        $refundedMonth = (float) CourseOrder::where('status', 'refunded')->whereDate('refunded_on', '>=', now()->startOfMonth())->sum('refund_amount');
        $coursesLive = Course::where('status', 'published')->count();
        $coursesDraft = Course::where('status', 'draft')->count();

        // Needs Attention
        $overdueCount = CourseEnrolment::where('status', 'overdue')->count();
        $atRiskCount = CourseEnrolment::where('status', 'at_risk')->count();
        $inactiveCount = CourseEnrolment::where('status', 'inactive')->count();
        $pendingMarkingCount = CourseLessonProgress::where('is_completed', 0)->whereNotNull('submitted_at')->count();
        $pendingCertificatesCount = CourseCertificate::where('status', 'pending')->count();

        // Weekly learning activity (past 8 weeks from real enrolment progress/activity)
        $chartWeeks = [];
        for ($w = 7; $w >= 0; $w--) {
            $start = now()->startOfWeek()->subWeeks($w);
            $end = (clone $start)->endOfWeek();
            $weekSeconds = (int) CourseLessonProgress::whereBetween('updated_at', [$start, $end])->sum('watched_seconds');
            $weekActive = CourseEnrolment::whereBetween('last_active_at', [$start, $end])->count();
            $chartWeeks[] = [
                'lbl' => $start->format('d M'),
                'val' => $weekSeconds > 0 ? round($weekSeconds / 3600, 1) : round($weekActive * 0.5, 1),
                'active' => $weekActive,
            ];
        }

        // Where learners stop (real DB drop-off lessons)
        $dropOffLessons = CourseEnrolment::with(['lastLesson', 'course'])
            ->whereIn('status', ['inactive', 'behind', 'at_risk', 'overdue'])
            ->whereNotNull('last_lesson_id')
            ->select('last_lesson_id', 'course_id', DB::raw('COUNT(*) as stop_count'))
            ->groupBy('last_lesson_id', 'course_id')
            ->orderByDesc('stop_count')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                return [
                    'title' => $row->lastLesson->title ?? 'Lesson #' . $row->last_lesson_id,
                    'course' => $row->course->title ?? 'Course',
                    'count' => (int) $row->stop_count,
                ];
            })
            ->values()
            ->all();

        // Recent enrolments
        $recentEnrolments = CourseEnrolment::with(['course', 'student', 'staff'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        return view('courses.dashboard', compact(
            'courses', 'totalEnrolments', 'completedEnrolments', 'activeLearnersWeek',
            'enrolledMonth', 'completedMonth', 'certificatesIssued', 'totalHoursLearned', 'completionRate',
            'revenueMonth', 'paidOrdersMonth', 'refundedMonth', 'coursesLive', 'coursesDraft', 'overdueCount', 'atRiskCount',
            'inactiveCount', 'pendingMarkingCount', 'pendingCertificatesCount',
            'chartWeeks', 'dropOffLessons', 'recentEnrolments'
        ));
    }

    /**
     * 2. All Courses Directory
     */
    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $categoryId = $request->get('category_id');
        $search = $request->get('search');

        $query = Course::with(['category', 'leadInstructor', 'enrolments', 'lessons']);

        if ($status === 'published') {
            $query->where('status', 'published');
        } elseif ($status === 'draft') {
            $query->where('status', 'draft');
        } elseif ($status === 'archived') {
            $query->where('status', 'archived');
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('subtitle', 'like', "%{$search}%")
                  ->orWhere('lead_instructor_name', 'like', "%{$search}%");
            });
        }

        $courses = $query->orderByDesc('id')->get();
        $categories = CourseCategory::where('is_active', 1)->orderBy('sort')->get();
        $allCount = Course::count();
        $publishedCount = Course::where('status', 'published')->count();
        $draftCount = Course::where('status', 'draft')->count();
        $archivedCount = Course::where('status', 'archived')->count();
        $totalLearners = CourseEnrolment::count();
        $activeWeek = CourseEnrolment::where('last_active_at', '>=', now()->subDays(7))->count();
        $completedMonth = CourseEnrolment::where('status', 'completed')->where('completed_at', '>=', now()->startOfMonth())->count();
        $overdueCount = CourseEnrolment::where('status', 'overdue')->count();

        return view('courses.index', compact(
            'courses', 'categories', 'status', 'categoryId', 'search',
            'allCount', 'publishedCount', 'draftCount', 'archivedCount', 'totalLearners',
            'activeWeek', 'completedMonth', 'overdueCount'
        ));
    }

    /**
     * Store new course draft
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $category = null;
        if ($request->filled('category_id')) {
            $category = CourseCategory::find($request->category_id);
        }

        $course = Course::create([
            'title' => $request->title,
            'subtitle' => $request->subtitle,
            'slug' => Str::slug($request->title) . '-' . rand(100, 999),
            'level' => $request->level ?? 'beginner',
            'category_id' => $request->category_id,
            'category_name' => $category ? $category->name : null,
            'lead_instructor_id' => Auth::id(),
            'lead_instructor_name' => Auth::user()->name,
            'status' => 'draft',
            'pricing_type' => 'free',
            'price' => 0.00,
            'audience_type' => 'all',
            'give_certificate' => 1,
            'certificate_kind' => 'completion',
            'certificate_design' => 'classic',
        ]);

        return redirect()->route('courses.edit', $course->id)->with('success', "Course '{$course->title}' created. You can now build sections and lessons.");
    }

    /**
     * 3. Course Builder / Edit (Details, Curriculum, Pricing, Learners, Engagement, Settings)
     */
    public function edit(Request $request, $id)
    {
        $course = Course::with([
            'category', 'sections.lessons.quizzes', 'enrolments.student.schoolClass', 'enrolments.staff', 'discussions'
        ])->findOrFail($id);

        $tab = $request->get('tab', 'details');
        $categories = CourseCategory::where('is_active', 1)->orderBy('sort')->get();
        $allStaff = Staff::all();
        $classes = SchoolClass::with('sections')->get();

        // Enrolments query for Learners tab
        $learnerStatus = $request->get('learner_status');
        $enrolmentsQuery = $course->enrolments()->with(['student.schoolClass', 'staff', 'lastLesson']);
        if ($learnerStatus) {
            $enrolmentsQuery->where('status', $learnerStatus);
        }
        $learners = $enrolmentsQuery->paginate(25);

        return view('courses.edit', compact(
            'course', 'tab', 'categories', 'allStaff', 'classes', 'learners', 'learnerStatus'
        ));
    }

    /**
     * Update course details / pricing / settings
     */
    public function update(Request $request, $id)
    {
        $course = Course::findOrFail($id);
        $tab = $request->get('_tab', 'details');

        if ($tab === 'pricing') {
            $course->update([
                'pricing_type' => $request->input('pricing_type', 'free'),
                'price' => (float)$request->input('price', 0),
                'compare_at_price' => $request->filled('compare_at_price') ? (float)$request->input('compare_at_price') : null,
                'access_days' => (int)$request->input('access_days', 0),
            ]);
            return back()->with('success', 'Course pricing and access duration saved.');
        }

        if ($tab === 'settings') {
            $course->update([
                'audience_type' => $request->input('audience_type', 'all'),
                'audience_classes' => $request->input('classes', []),
                'video_completion_pct' => (int)$request->input('video_completion_pct', 90),
                'target_pace_days' => (int)$request->input('target_pace_days', 30),
                'lock_skip' => $request->boolean('lock_skip'),
                'linear_progression' => $request->boolean('linear_progression'),
                'completion_required_pct' => (int)$request->input('completion_required_pct', 100),
                'min_enrolled_days' => (int)$request->input('min_enrolled_days', 0),
                'give_certificate' => $request->boolean('give_certificate'),
                'certificate_kind' => $request->input('certificate_kind', 'completion'),
                'certificate_design' => $request->input('certificate_design', 'classic'),
                'distinction_score' => (float)$request->input('distinction_score', 85.0),
                'distinction_design' => $request->input('distinction_design', 'classic'),
                'hold_certificates' => $request->boolean('hold_certificates'),
                'cpd_hours' => (float)$request->input('cpd_hours', 0),
            ]);
            return back()->with('success', 'Audience and completion settings saved.');
        }

        // Details update
        $category = CourseCategory::find($request->category_id);
        $leadStaff = Staff::find($request->lead_instructor_id);

        $course->update([
            'title' => $request->input('title', $course->title),
            'subtitle' => $request->input('subtitle', $course->subtitle),
            'description' => $request->input('description', $course->description),
            'what_you_will_learn' => $request->input('what_you_will_learn', $course->what_you_will_learn),
            'prerequisites' => $request->input('prerequisites', $course->prerequisites),
            'cover_image' => $request->input('cover_image', $course->cover_image),
            'promo_video_url' => $request->input('promo_video_url', $course->promo_video_url),
            'category_id' => $request->input('category_id'),
            'category_name' => $category ? $category->name : null,
            'level' => $request->input('level', $course->level),
            'language' => $request->input('language', $course->language),
            'lead_instructor_id' => $request->input('lead_instructor_id'),
            'lead_instructor_name' => $leadStaff ? "{$leadStaff->first_name} {$leadStaff->last_name}" : $course->lead_instructor_name,
            'instructor_ids' => $request->input('instructor_ids', []),
        ]);

        return back()->with('success', 'Course details updated successfully.');
    }

    /**
     * Publish / Unpublish course
     */
    public function togglePublish($id)
    {
        $course = Course::findOrFail($id);
        if ($course->status === 'published') {
            $course->status = 'draft';
            $msg = "Course '{$course->title}' is now in Draft mode.";
        } else {
            $course->status = 'published';
            $course->published_at = now();
            $msg = "Course '{$course->title}' published successfully.";
        }
        $course->save();
        return back()->with('success', $msg);
    }

    /**
     * Duplicate course
     */
    public function duplicate($id)
    {
        $original = Course::with('sections.lessons.quizzes')->findOrFail($id);
        $replica = $original->replicate(['slug']);
        $replica->title = $original->title . ' (Copy)';
        $replica->slug = Str::slug($replica->title) . '-' . rand(100, 999);
        $replica->status = 'draft';
        $replica->save();

        foreach ($original->sections as $sec) {
            $newSec = $sec->replicate();
            $newSec->course_id = $replica->id;
            $newSec->save();

            foreach ($sec->lessons as $les) {
                $newLes = $les->replicate();
                $newLes->course_id = $replica->id;
                $newLes->section_id = $newSec->id;
                $newLes->save();

                foreach ($les->quizzes as $q) {
                    $newQ = $q->replicate();
                    $newQ->lesson_id = $newLes->id;
                    $newQ->save();
                }
            }
        }

        return redirect()->route('courses.edit', $replica->id)->with('success', "Course duplicated as '{$replica->title}'.");
    }

    /**
     * Archive course
     */
    public function archive($id)
    {
        $course = Course::findOrFail($id);
        $course->status = 'archived';
        $course->save();
        return redirect()->route('courses.index')->with('success', "Course '{$course->title}' has been archived.");
    }

    /**
     * Delete course
     */
    public function destroy($id)
    {
        $course = Course::findOrFail($id);
        $title = $course->title;
        $course->delete();
        return redirect()->route('courses.index')->with('success', "Course '{$title}' was deleted.");
    }

    /**
     * Section management
     */
    public function storeSection(Request $request, $courseId)
    {
        $request->validate(['title' => 'required|string|max:255']);
        $maxSort = CourseSection::where('course_id', $courseId)->max('sort') ?? 0;

        CourseSection::create([
            'course_id' => $courseId,
            'title' => $request->title,
            'sort' => $maxSort + 1,
            'drip_mode' => $request->input('drip_mode', 'immediate'),
            'drip_days' => (int)$request->input('drip_days', 0),
            'drip_date' => $request->input('drip_date'),
        ]);

        return back()->with('success', "Section '{$request->title}' added.");
    }

    public function updateSection(Request $request, $sectionId)
    {
        $sec = CourseSection::findOrFail($sectionId);
        $sec->update([
            'title' => $request->input('title', $sec->title),
            'drip_mode' => $request->input('drip_mode', $sec->drip_mode),
            'drip_days' => (int)$request->input('drip_days', $sec->drip_days),
            'drip_date' => $request->input('drip_date', $sec->drip_date),
        ]);
        return back()->with('success', "Section updated.");
    }

    public function destroySection($sectionId)
    {
        $sec = CourseSection::findOrFail($sectionId);
        $sec->delete();
        return back()->with('success', 'Section and its lessons removed.');
    }

    /**
     * Lesson management
     */
    public function storeLesson(Request $request, $courseId)
    {
        $request->validate([
            'section_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'type' => 'required|string',
        ]);

        $maxSort = CourseLesson::where('section_id', $request->section_id)->max('sort') ?? 0;

        CourseLesson::create([
            'course_id' => $courseId,
            'section_id' => $request->section_id,
            'title' => $request->title,
            'type' => $request->type,
            'content' => $request->input('content'),
            'video_url' => $request->input('video_url'),
            'pdf_url' => $request->input('pdf_url'),
            'duration_minutes' => (int)$request->input('duration_minutes', 5),
            'sort' => $maxSort + 1,
            'is_preview' => $request->boolean('is_preview'),
            'is_required' => $request->boolean('is_required', true),
            'pass_score' => (int)$request->input('pass_score', 5),
            'max_score' => (int)$request->input('max_score', 10),
            'assignment_prompt' => $request->input('assignment_prompt'),
        ]);

        return back()->with('success', "Lesson '{$request->title}' added to curriculum.");
    }

    public function updateLesson(Request $request, $lessonId)
    {
        $lesson = CourseLesson::findOrFail($lessonId);
        $lesson->update($request->only([
            'title', 'content', 'video_url', 'pdf_url', 'duration_minutes',
            'is_preview', 'is_required', 'pass_score', 'max_score', 'assignment_prompt'
        ]));
        return back()->with('success', "Lesson '{$lesson->title}' updated.");
    }

    public function destroyLesson($lessonId)
    {
        $lesson = CourseLesson::findOrFail($lessonId);
        $lesson->delete();
        return back()->with('success', 'Lesson removed.');
    }

    /**
     * Enrol learners action
     */
    public function enrolLearners(Request $request, $courseId)
    {
        $course = Course::findOrFail($courseId);
        $studentIds = (array)$request->input('student_ids', []);
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');

        if ($classId) {
            $q = Student::where('class_id', $classId);
            if ($sectionId) $q->where('section_id', $sectionId);
            $studentIds = array_merge($studentIds, $q->pluck('id')->toArray());
        }

        $enrolledCount = 0;
        $totalLessons = $course->lessons()->count();

        foreach (array_unique($studentIds) as $sId) {
            $exists = CourseEnrolment::where('course_id', $courseId)
                ->where('user_type', 'student')
                ->where('user_id', $sId)
                ->first();

            if (!$exists) {
                CourseEnrolment::create([
                    'course_id' => $courseId,
                    'user_type' => 'student',
                    'user_id' => $sId,
                    'student_id' => $sId,
                    'enrolled_how' => 'school',
                    'status' => 'not_started',
                    'progress_pct' => 0,
                    'completed_lessons_count' => 0,
                    'total_lessons_count' => $totalLessons,
                    'last_active_at' => now(),
                    'due_date' => $request->filled('due_date') ? $request->due_date : now()->addDays($course->target_pace_days ?: 30),
                ]);
                $enrolledCount++;
            }
        }

        return back()->with('success', "Enrolled {$enrolledCount} learners into {$course->title}.");
    }

    /**
     * Bulk actions on enrolled learners
     */
    public function learnerAction(Request $request, $courseId)
    {
        $action = $request->input('action');
        $enrolmentIds = $request->input('enrolment_ids', []);

        if (empty($enrolmentIds)) {
            return back()->with('warning', 'Please select at least one learner.');
        }

        if ($action === 'mark_complete') {
            CourseEnrolment::whereIn('id', $enrolmentIds)->update([
                'status' => 'completed',
                'progress_pct' => 100.00,
                'completed_at' => now(),
            ]);
            $msg = 'Selected learners marked as completed.';
        } elseif ($action === 'pause') {
            CourseEnrolment::whereIn('id', $enrolmentIds)->update([
                'status' => 'paused',
                'paused_at' => now(),
            ]);
            $msg = 'Selected learners paused.';
        } elseif ($action === 'resume') {
            CourseEnrolment::whereIn('id', $enrolmentIds)->update([
                'status' => 'on_track',
                'paused_at' => null,
            ]);
            $msg = 'Selected learners resumed.';
        } elseif ($action === 'unenrol') {
            CourseEnrolment::whereIn('id', $enrolmentIds)->delete();
            $msg = 'Selected learners un-enrolled from course.';
        } elseif ($action === 'set_due_date') {
            CourseEnrolment::whereIn('id', $enrolmentIds)->update([
                'due_date' => $request->input('due_date', now()->addDays(30)),
            ]);
            $msg = 'Due date updated for selected learners.';
        } else {
            $msg = 'Action executed.';
        }

        return back()->with('success', $msg);
    }

    /**
     * 4. Course Preview as Learner / Player
     */
    public function preview(Request $request, $courseId, $lessonId = null)
    {
        $course = Course::with(['sections.lessons'])->findOrFail($courseId);
        $firstLesson = $course->lessons()->orderBy('sort')->first();
        $currentLesson = $lessonId ? CourseLesson::with('quizzes')->findOrFail($lessonId) : $firstLesson;

        // Next and Previous lesson
        $allLessons = $course->lessons()->orderBy('sort')->get();
        $currentIndex = $allLessons->search(fn($l) => $l->id == ($currentLesson ? $currentLesson->id : 0));
        $prevLesson = $currentIndex > 0 ? $allLessons[$currentIndex - 1] : null;
        $nextLesson = ($currentIndex !== false && $currentIndex < $allLessons->count() - 1) ? $allLessons[$currentIndex + 1] : null;

        return view('courses.preview', compact(
            'course', 'currentLesson', 'allLessons', 'prevLesson', 'nextLesson'
        ));
    }

    /**
     * 5. My Learning Portal (Student/Staff Learner View)
     */
    public function learn(Request $request)
    {
        $userId = Auth::id();
        $enrolments = CourseEnrolment::with(['course.sections.lessons', 'lastLesson'])
            ->where('user_id', $userId)
            ->get();

        if ($enrolments->isEmpty()) {
            $enrolments = CourseEnrolment::with(['course.sections.lessons', 'lastLesson'])->limit(6)->get();
        }

        $catalog = Course::where('status', 'published')->get();

        return view('courses.learn', compact('enrolments', 'catalog'));
    }

    /**
     * 6. Course Marking Queue
     */
    public function marking(Request $request)
    {
        $query = CourseLessonProgress::with(['course', 'lesson', 'enrolment.student.schoolClass', 'enrolment.student.section', 'enrolment.staff'])
            ->where('is_completed', 0)
            ->whereNotNull('submitted_at');

        if ($request->filled('course')) {
            $query->where('course_id', $request->integer('course'));
        }

        $submissions = $query->orderByDesc('id')->get();
        $markedCount = CourseLessonProgress::where('is_completed', 1)->whereNotNull('marked_at')->count();

        return view('courses.marking', compact('submissions', 'markedCount'));
    }

    public function markSubmission(Request $request, $id)
    {
        $request->validate([
            'score' => 'required|numeric|min:0',
        ]);

        $sub = CourseLessonProgress::findOrFail($id);
        $sub->update([
            'score' => (float)$request->score,
            'teacher_feedback' => $request->feedback,
            'is_completed' => 1,
            'completed_at' => now(),
            'marked_by' => Auth::id(),
            'marked_at' => now(),
        ]);

        // Increment enrolment progress
        if ($sub->enrolment) {
            $enrol = $sub->enrolment;
            $enrol->increment('completed_lessons_count');
            $total = max(1, $enrol->total_lessons_count);
            $enrol->progress_pct = round(($enrol->completed_lessons_count / $total) * 100, 2);
            if ($enrol->progress_pct >= 100) {
                $enrol->status = 'completed';
                $enrol->completed_at = now();
            }
            $enrol->save();
        }

        return back()->with('success', 'Submission marked and feedback recorded.');
    }

    /**
     * 7. Course Reports / 360 Analytics
     */
    public function reports(Request $request)
    {
        $courseIds = $request->input('courses', []);
        $classId = $request->input('class_id');
        $sectionId = $request->input('section_id');
        $status = $request->input('status');
        $search = $request->input('search');
        $instructorId = $request->input('instructor_id');
        $categoryId = $request->input('category_id');

        $query = CourseEnrolment::with(['course.category', 'course.leadInstructor', 'student.schoolClass', 'staff', 'lastLesson']);

        if (!empty($courseIds)) {
            $query->whereIn('course_id', (array)$courseIds);
        }
        if ($status && $status !== 'any') {
            $query->where('status', $status);
        }
        if ($search) {
            $query->whereHas('student', function ($sq) use ($search) {
                $sq->where('first_name', 'like', "%{$search}%")
                   ->orWhere('last_name', 'like', "%{$search}%")
                   ->orWhere('admission_no', 'like', "%{$search}%");
            });
        }
        if ($classId) {
            $query->whereHas('student', fn($sq) => $sq->where('class_id', $classId));
        }

        $enrolments = $query->orderByDesc('id')->paginate(25);

        // KPI aggregates
        $totalEnrolments = CourseEnrolment::count();
        $completedCount = CourseEnrolment::where('status', 'completed')->count();
        $avgProgress = round((float) CourseEnrolment::avg('progress_pct'), 1);
        $totalHours = round(CourseEnrolment::sum('time_spent_seconds') / 3600, 1);
        $overdueCount = CourseEnrolment::where('status', 'overdue')->count();
        $atRiskCount = CourseEnrolment::where('status', 'at_risk')->count();
        $needAttention = $overdueCount + $atRiskCount;

        $courses = Course::all();
        $classes = SchoolClass::with('sections')->get();
        $categories = CourseCategory::all();
        $instructors = Staff::all();

        return view('courses.reports', compact(
            'enrolments', 'totalEnrolments', 'completedCount', 'avgProgress',
            'totalHours', 'needAttention', 'overdueCount', 'atRiskCount',
            'courses', 'classes', 'categories', 'instructors', 'courseIds',
            'status', 'search'
        ));
    }

    public function exportReports(Request $request)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="Course_Reports_' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['ID', 'Learner Name', 'Role', 'Course', 'Progress %', 'Lessons Done', 'Score', 'Time Spent (min)', 'Due Date', 'Status']);

            $enrols = CourseEnrolment::with(['course', 'student', 'staff'])->get();
            foreach ($enrols as $e) {
                fputcsv($file, [
                    $e->id,
                    $e->learner_name,
                    ucfirst($e->user_type),
                    $e->course->title ?? '',
                    $e->progress_pct . '%',
                    "{$e->completed_lessons_count}/{$e->total_lessons_count}",
                    $e->score ? $e->score . '%' : '—',
                    round($e->time_spent_seconds / 60),
                    $e->due_date ? $e->due_date->format('Y-m-d') : '—',
                    $e->status,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * 8. Course Certificates
     */
    public function certificates(Request $request)
    {
        $status = $request->get('status', 'all');
        $q = trim((string) $request->get('q', ''));
        $query = CourseCertificate::with(['course', 'student', 'staff']);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('learner_name', 'like', "%{$q}%")
                    ->orWhere('certificate_no', 'like', "%{$q}%")
                    ->orWhereHas('course', fn ($cq) => $cq->where('title', 'like', "%{$q}%"));
            });
        }

        $certificates = $query->orderByDesc('id')->get();
        $totalIssued = CourseCertificate::where('status', 'issued')->count();
        $pendingCount = CourseCertificate::where('status', 'pending')->count();
        $revokedCount = CourseCertificate::where('status', 'revoked')->count();

        return view('courses.certificates', compact(
            'certificates', 'totalIssued', 'pendingCount', 'revokedCount', 'status'
        ));
    }

    public function certificateAction(Request $request)
    {
        $action = $request->input('action');
        $certIds = $request->input('cert_ids', []);

        if (empty($certIds)) {
            return back()->with('warning', 'Please select at least one certificate.');
        }

        if ($action === 'approve') {
            CourseCertificate::whereIn('id', $certIds)->update(['status' => 'issued', 'issued_at' => now()]);
            $msg = 'Selected certificates approved and issued.';
        } elseif ($action === 'revoke') {
            CourseCertificate::whereIn('id', $certIds)->update([
                'status' => 'revoked',
                'revoked_reason' => $request->input('reason', 'Revoked by Administrator')
            ]);
            $msg = 'Selected certificates revoked.';
        } elseif ($action === 'reissue') {
            CourseCertificate::whereIn('id', $certIds)->update(['status' => 'issued', 'issued_at' => now()]);
            $msg = 'Certificates re-issued with refreshed details.';
        } else {
            $msg = 'Action executed.';
        }

        return back()->with('success', $msg);
    }

    public function printCertificate($id)
    {
        $cert = CourseCertificate::with('course')->findOrFail($id);
        $schoolId = Auth::user()->school_id ?? null;
        $school = ($schoolId ? School::find($schoolId) : null) ?? School::query()->orderBy('id')->first();
        return view('courses.certificate_print', compact('cert', 'school'));
    }

    /**
     * 9. Course Orders & Record Office Payment
     */
    public function orders(Request $request)
    {
        $orders = CourseOrder::with(['course', 'coupon', 'student', 'staff'])->orderByDesc('id')->get();
        $totalRevenue = CourseOrder::where('status', 'paid')->sum('amount');
        $refundedRevenue = CourseOrder::where('status', 'refunded')->sum('refund_amount');

        return view('courses.orders', compact('orders', 'totalRevenue', 'refundedRevenue'));
    }

    public function createOrder(Request $request)
    {
        $courses = Course::where('status', 'published')->get();
        $students = Student::with('schoolClass')->get();
        $coupons = CourseCoupon::where('is_active', 1)->get();
        $bankAccounts = BankAccount::all();

        return view('courses.order_new', compact('courses', 'students', 'coupons', 'bankAccounts'));
    }

    public function storeOrder(\App\Http\Requests\Courses\StoreCourseOrderRequest $request)
    {
        $course = Course::findOrFail($request->course_id);
        $student = Student::findOrFail($request->learner_id);

        try {
            $order = DB::transaction(function () use ($request, $course, $student) {
                $alreadyBought = CourseOrder::where('course_id', $course->id)
                    ->where('user_type', 'student')->where('user_id', $student->id)
                    ->where('status', 'paid')->lockForUpdate()->exists();
                if ($alreadyBought) {
                    throw new \RuntimeException("{$student->full_name} has already bought this course.");
                }

                // The price is the course's; a coupon may reduce it. The amount typed
                // at the office must match what is actually due.
                $price = round((float) $course->price, 2);
                [$coupon, $discount] = $this->applyCoupon($request->input('coupon'), $course, $student, $price);
                $due = round($price - $discount, 2);

                if (abs($due - (float) $request->amount) >= 0.01) {
                    throw new \RuntimeException(sprintf('Amount due is ₹%s%s, but ₹%s was entered.',
                        number_format($due, 2), $coupon ? " after coupon {$coupon->code}" : '', number_format((float) $request->amount, 2)));
                }

                $order = CourseOrder::create([
                    'order_no' => 'CO-PENDING-' . Str::random(8),
                    'receipt_no' => 'CRS-RCP-PENDING-' . Str::random(8),
                    'course_id' => $course->id,
                    'user_type' => 'student',
                    'user_id' => $student->id,
                    'buyer_name' => $student->full_name,
                    'amount' => $due,
                    'coupon_id' => $coupon?->id,
                    'coupon_code' => $coupon?->code,
                    'discount_amount' => $discount,
                    'pay_mode' => $request->pay_mode,
                    'payment_channel' => 'office',
                    'reference_no' => $request->reference,
                    'school_bank_account_id' => $request->school_bank_account_id,
                    'status' => 'paid',
                    'paid_on' => $request->paid_on ?? now()->format('Y-m-d'),
                    'notes' => 'Office payment recorded by ' . Auth::user()->name,
                    'created_by' => Auth::id(),
                ]);
                // Numbers from the row id: unique without counting rows.
                $order->update([
                    'order_no' => 'CO-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                    'receipt_no' => 'CRS-RCP-' . date('Y') . '-' . str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                ]);

                if ($coupon) {
                    $coupon->increment('times_used');
                }

                $enrolment = CourseEnrolment::where('course_id', $course->id)
                    ->where('user_type', 'student')->where('user_id', $student->id)->first();
                $access = [
                    'enrolled_how' => 'bought',
                    'status' => 'on_track',
                    'paused_at' => null,
                    'last_active_at' => now(),
                    'due_date' => now()->addDays($course->access_days ?: 365),
                ];
                if ($enrolment) {
                    // Re-buying after a refund gives access back.
                    if ($enrolment->status === 'cancelled') {
                        $enrolment->update($access);
                    }
                } else {
                    CourseEnrolment::create($access + [
                        'course_id' => $course->id,
                        'user_type' => 'student',
                        'user_id' => $student->id,
                        'student_id' => $student->id,
                        'progress_pct' => 0,
                        'completed_lessons_count' => 0,
                        'total_lessons_count' => $course->lessons()->count(),
                    ]);
                }

                return $order;
            });
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['amount' => $e->getMessage()]);
        }

        return redirect()->route('courses.orders')->with('success', "Payment {$order->receipt_no} recorded and {$student->full_name} enrolled.");
    }

    /**
     * Validates a coupon for this course and learner.
     *
     * @return array{0: ?CourseCoupon, 1: float} the coupon (locked) and the discount
     */
    private function applyCoupon(?string $code, Course $course, Student $student, float $price): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return [null, 0.0];
        }

        $coupon = CourseCoupon::where('code', $code)->lockForUpdate()->first();
        $fail = fn (string $why) => throw new \RuntimeException("Coupon {$code}: {$why}");

        if (!$coupon || !$coupon->is_active) {
            $fail('not found or not active.');
        }
        if ($coupon->starts_at && today()->lt($coupon->starts_at)) {
            $fail('not valid until ' . $coupon->starts_at->format('d M Y') . '.');
        }
        if ($coupon->ends_at && today()->gt($coupon->ends_at)) {
            $fail('expired on ' . $coupon->ends_at->format('d M Y') . '.');
        }
        if ($coupon->max_uses !== null && (int) $coupon->times_used >= (int) $coupon->max_uses) {
            $fail('has been used the maximum number of times.');
        }
        $courseIds = array_map('intval', (array) ($coupon->course_ids ?? []));
        if ($courseIds && !in_array((int) $course->id, $courseIds, true)) {
            $fail('does not apply to this course.');
        }
        if ($price < (float) $coupon->min_amount) {
            $fail('needs a course price of at least ₹' . number_format((float) $coupon->min_amount, 2) . '.');
        }
        if ((int) $coupon->per_learner_limit > 0) {
            $used = CourseOrder::where('coupon_id', $coupon->id)
                ->where('user_type', 'student')->where('user_id', $student->id)
                ->where('status', 'paid')->count();
            if ($used >= (int) $coupon->per_learner_limit) {
                $fail('already used by this learner.');
            }
        }

        $discount = $coupon->type === 'percent'
            ? $price * min(100, (float) $coupon->value) / 100
            : (float) $coupon->value;

        return [$coupon, round(min($discount, $price), 2)];
    }

    public function receiptOrder($id)
    {
        $order = CourseOrder::with(['course', 'student.schoolClass', 'student.section', 'coupon'])->findOrFail($id);
        $school = School::first();
        return view('courses.order_receipt', compact('order', 'school'));
    }

    public function refundOrder(Request $request, $id)
    {
        $request->validate(['reason' => 'nullable|string|max:255']);

        try {
            $order = DB::transaction(function () use ($request, $id) {
                $order = CourseOrder::lockForUpdate()->findOrFail($id);
                if ($order->status !== 'paid') {
                    throw new \RuntimeException("Order {$order->order_no} is {$order->status}; only paid orders can be refunded.");
                }

                $order->update([
                    'status' => 'refunded',
                    'refunded_on' => now()->format('Y-m-d'),
                    'refund_amount' => $order->amount,
                    'refund_reason' => $request->input('reason') ?: 'Refunded at office',
                ]);

                // The learner bought access; the refund takes it away.
                CourseEnrolment::where('course_id', $order->course_id)
                    ->where('user_type', $order->user_type)
                    ->where('user_id', $order->user_id)
                    ->where('enrolled_how', 'bought')
                    ->update(['status' => 'cancelled', 'paused_at' => now()]);

                CourseCertificate::where('course_id', $order->course_id)
                    ->where('user_type', $order->user_type)
                    ->where('user_id', $order->user_id)
                    ->update(['status' => 'revoked', 'revoked_reason' => 'Order refunded']);

                return $order;
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order {$order->order_no} refunded (₹" . number_format((float) $order->amount, 2) . '); course access removed.');
    }

    /**
     * 10. Course Coupons
     */
    public function coupons(Request $request)
    {
        $coupons = CourseCoupon::orderByDesc('id')->get();
        $courses = Course::all();
        return view('courses.coupons', compact('coupons', 'courses'));
    }

    public function storeCoupon(\App\Http\Requests\Courses\StoreCourseCouponRequest $request)
    {
        $type = $request->input('type', 'percent');
        if ($type === 'percent' && (float) $request->value > 100) {
            return back()->withInput()->withErrors(['value' => 'A percentage coupon cannot be more than 100%.']);
        }

        $code = strtoupper(trim($request->code));
        if (CourseCoupon::where('code', $code)->exists()) {
            return back()->withInput()->withErrors(['code' => "Coupon {$code} already exists."]);
        }

        CourseCoupon::create([
            'code' => $code,
            'type' => $type,
            'value' => (float) $request->value,
            'course_ids' => array_map('intval', $request->input('course_ids', [])),
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
            'max_uses' => (int) $request->input('max_uses', 100),
            'per_learner_limit' => (int) $request->input('per_learner_limit', 1),
            'min_amount' => (float) $request->input('min_amount', 0),
            'note' => $request->note,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Coupon '{$code}' created.");
    }

    public function toggleCoupon($id)
    {
        $coupon = CourseCoupon::findOrFail($id);
        $coupon->is_active = !$coupon->is_active;
        $coupon->save();
        return back()->with('success', "Coupon '{$coupon->code}' status updated.");
    }

    public function destroyCoupon($id)
    {
        $coupon = CourseCoupon::findOrFail($id);
        $coupon->delete();
        return back()->with('success', 'Coupon deleted.');
    }

    /**
     * 11. Course Categories
     */
    public function categories(Request $request)
    {
        $categories = CourseCategory::withCount('courses')->orderBy('sort')->get();
        return view('courses.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|max:150']);
        $maxSort = CourseCategory::max('sort') ?? 0;

        CourseCategory::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'sort' => $request->filled('sort') ? (int)$request->sort : ($maxSort + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', "Category '{$request->name}' added.");
    }

    public function updateCategory(Request $request, $id)
    {
        $cat = CourseCategory::findOrFail($id);
        $cat->update([
            'name' => $request->input('name', $cat->name),
            'sort' => (int)$request->input('sort', $cat->sort),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $cat->is_active,
        ]);
        return back()->with('success', "Category updated.");
    }

    public function destroyCategory($id)
    {
        $cat = CourseCategory::findOrFail($id);
        $cat->delete();
        return back()->with('success', 'Category deleted.');
    }

    /**
     * 12. Course Settings & Post GL to Accounts
     */
    public function settings(Request $request)
    {
        $settings = CourseSetting::pluck('value', 'key');
        $incomeHeads = IncomeHead::all();
        $expenseHeads = ExpenseHead::all();
        $bankAccounts = BankAccount::all();

        return view('courses.settings', compact('settings', 'incomeHeads', 'expenseHeads', 'bankAccounts'));
    }

    public function saveSettings(Request $request)
    {
        foreach ($request->except(['_token']) as $k => $v) {
            CourseSetting::set($k, $v);
        }
        return back()->with('success', 'Online courses configuration saved successfully.');
    }

    public function postAccounts(Request $request)
    {
        $schoolId = Auth::user()->school_id ?? 1;
        $incomeHead = IncomeHead::firstOrCreate(['name' => 'Online Course Income'], ['school_id' => $schoolId, 'description' => 'Course sales']);
        $expenseHead = ExpenseHead::firstOrCreate(['name' => 'Online Course Refunds'], ['school_id' => $schoolId, 'description' => 'Course refunds']);

        $paidOrders = CourseOrder::where('status', 'paid')->get();
        $postedCount = 0;

        foreach ($paidOrders as $ord) {
            Income::firstOrCreate(
                ['invoice_number' => $ord->receipt_no],
                [
                    'school_id' => $schoolId,
                    'income_head_id' => $incomeHead->id,
                    'name' => "Course Sale: {$ord->buyer_name}",
                    'date' => $ord->paid_on ?? now()->format('Y-m-d'),
                    'amount' => $ord->amount,
                    'invoice_number' => $ord->receipt_no,
                    'invoice_no' => $ord->receipt_no,
                    'payment_method' => $ord->pay_mode ?? 'Cash',
                    'description' => "Order #{$ord->order_no}",
                ]
            );
            $postedCount++;
        }

        return back()->with('success', "Posted {$postedCount} course entries into General Ledger Accounts.");
    }

    /**
     * 13. Course Guide
     */
    public function guide(Request $request)
    {
        return view('courses.guide');
    }
}

