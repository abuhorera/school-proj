<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\HpcFramework;
use App\Models\HpcActivity;
use App\Models\HpcActivityMark;
use App\Models\HpcCard;
use App\Models\HpcCardSetting;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\AcademicSession;
use App\Models\School;
use App\Models\SchoolComplianceProfile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use App\Services\Ai\AiUsageTracker;
use App\Services\Ai\GeminiClient;
use App\Services\Ai\PiiSanitizer;

class HpcController extends Controller
{
    /**
     * HPC Dashboard Overview
     */
    public function dashboard()
    {
        $frameworks = HpcFramework::withCount('classes')->get();
        $activeFrameworksCount = $frameworks->where('is_active', true)->count();
        $totalClassesCount = SchoolClass::count();
        $assignedClassesCount = $frameworks->sum('classes_count');
        $unassignedClassesCount = max(0, $totalClassesCount - $assignedClassesCount);

        $totalCardsCount = HpcCard::count();
        $publishedCardsCount = HpcCard::where('status', 'published')->count();
        $draftCardsCount = HpcCard::where('status', 'draft')->count();
        $submittedCardsCount = HpcCard::where('status', 'teacher_submitted')->count();
        $reviewedCardsCount = HpcCard::where('status', 'reviewed')->count();

        $totalActivitiesCount = HpcActivity::count();

        $recentCards = HpcCard::with(['student', 'schoolClass', 'framework'])
            ->latest()
            ->take(8)
            ->get();

        $setting = HpcCardSetting::first() ?? new HpcCardSetting();

        return view('hpc.dashboard', compact(
            'frameworks',
            'activeFrameworksCount',
            'totalClassesCount',
            'assignedClassesCount',
            'unassignedClassesCount',
            'totalCardsCount',
            'publishedCardsCount',
            'draftCardsCount',
            'submittedCardsCount',
            'reviewedCardsCount',
            'totalActivitiesCount',
            'recentCards',
            'setting'
        ));
    }

    /**
     * Activities Ledger
     */
    public function activities(Request $request)
    {
        $query = HpcActivity::with(['schoolClass', 'framework', 'marks']);

        if ($request->filled('type')) {
            $query->where('activity_type', $request->type);
        }

        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', $request->school_class_id);
        }

        if ($request->filled('q')) {
            $query->where('title', 'like', '%' . $request->q . '%');
        }

        $activities = $query->latest()->paginate(15)->withQueryString();
        $classes = SchoolClass::orderBy('name')->get();
        $activityTypes = ['Learning Activity', 'Group Project Work', 'Problem-based Task', 'Creative Expression', 'Physical Game', 'Experiential Inquiry'];

        return view('hpc.activities', compact('activities', 'classes', 'activityTypes'));
    }

    /**
     * Show New Activity Form
     */
    public function createActivity()
    {
        $frameworks = HpcFramework::where('is_active', true)->get();
        $classes = SchoolClass::orderBy('name')->get();
        $domains = [
            'Physical Development',
            'Socio-Emotional and Ethical Development',
            'Cognitive Development',
            'Language and Literacy Development',
            'Aesthetic and Cultural Development',
            'Positive Learning Habits',
        ];
        $pedagogies = [
            'Toy-based', 'Storytelling', 'Arts-integrated', 'Play-based', 'Experiential',
            'Sports-integrated', 'Peer tutoring', 'Nature exploration', 'Roleplay',
        ];

        return view('hpc.create_activity', compact('frameworks', 'classes', 'domains', 'pedagogies'));
    }

    /**
     * Store New Activity
     */
    public function storeActivity(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'school_class_id' => 'required|exists:classes,id',
            'domain' => 'required|string',
            'activity_type' => 'nullable|string',
            'term' => 'nullable|string',
            'duration_minutes' => 'nullable|integer',
            'prompt' => 'nullable|string',
        ]);

        $activity = HpcActivity::create([
            'framework_id' => $request->framework_id,
            'school_class_id' => $request->school_class_id,
            'title' => $request->title,
            'activity_type' => $request->activity_type ?? 'Learning Activity',
            'domain' => $request->domain,
            'interaction_type' => $request->interaction_type ?? 'Individual',
            'duration_minutes' => $request->duration_minutes ?? 45,
            'term' => $request->term ?? 'Full year',
            'prompt' => $request->prompt,
            'pedagogies_json' => $request->pedagogies ?? [],
            'conducted_date' => now()->toDateString(),
        ]);

        return redirect()->route('hpc.activities')->with('success', 'HPC Activity created successfully.');
    }

    /**
     * Mark Activity Grid for Students
     */
    public function markActivity($id)
    {
        $activity = HpcActivity::with(['schoolClass', 'framework'])->findOrFail($id);
        
        // Fetch students in this class
        $students = Student::whereHas('enrollments', function ($q) use ($activity) {
            $q->where('class_id', $activity->school_class_id);
        })->get();

        if ($students->isEmpty()) {
            $students = Student::take(10)->get();
        }

        $existingMarks = HpcActivityMark::where('activity_id', $activity->id)
            ->get()
            ->keyBy('student_id');

        $rubricCriteria = ['Awareness', 'Sensitivity', 'Creativity'];

        return view('hpc.mark_activity', compact('activity', 'students', 'existingMarks', 'rubricCriteria'));
    }

    /**
     * Save Marks for Activity
     */
    public function saveActivityMark(Request $request, $id)
    {
        $activity = HpcActivity::findOrFail($id);
        $levels = $request->input('levels', []);
        $observations = $request->input('observations', []);
        $challenges = $request->input('challenges', []);

        foreach ($levels as $studentId => $criteriaLevels) {
            HpcActivityMark::updateOrCreate(
                ['activity_id' => $activity->id, 'student_id' => $studentId],
                [
                    'levels_json' => $criteriaLevels,
                    'observations' => $observations[$studentId] ?? null,
                    'challenges' => $challenges[$studentId] ?? null,
                ]
            );
        }

        return redirect()->route('hpc.activities')->with('success', 'Learner marks and rubrics saved successfully.');
    }

    /**
     * Delete Activity
     */
    public function destroyActivity($id)
    {
        $activity = HpcActivity::findOrFail($id);
        $activity->marks()->delete();
        $activity->delete();

        return redirect()->route('hpc.activities')->with('success', 'Activity removed successfully.');
    }

    /**
     * Cards Listing Hub
     */
    public function cards(Request $request)
    {
        $query = HpcCard::with(['student', 'schoolClass', 'framework']);

        if ($request->filled('school_class_id')) {
            $query->where('school_class_id', $request->school_class_id);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $term = $request->q;
            $query->whereHas('student', function ($sq) use ($term) {
                $sq->where('first_name', 'like', "%{$term}%")
                   ->orWhere('last_name', 'like', "%{$term}%")
                   ->orWhere('admission_no', 'like', "%{$term}%");
            });
        }

        $cards = $query->latest()->paginate(15)->withQueryString();
        $classes = SchoolClass::orderBy('name')->get();

        return view('hpc.cards', compact('cards', 'classes'));
    }

    /**
     * Create Cards Step
     */
    public function createCards(Request $request)
    {
        $classes = SchoolClass::orderBy('name')->get();
        $selectedClassId = $request->school_class_id;
        $term = $request->term ?? 'Full year';
        $students = collect();

        if ($selectedClassId) {
            $students = Student::whereHas('enrollments', function ($q) use ($selectedClassId) {
                $q->where('class_id', $selectedClassId);
            })->get();

            if ($students->isEmpty()) {
                $students = Student::take(15)->get();
            }
        }

        return view('hpc.create_cards', compact('classes', 'selectedClassId', 'term', 'students'));
    }

    /**
     * The Part A1 "general information" a new HPC card starts with, read from the database.
     *
     * Every one of these fields used to be a literal in storeCards(), written onto the card
     * of each real student it generated:
     *
     *   school_name   'YUG INTERNATIONAL SCHOOL'      the demo school, whoever owned the
     *                                                 database
     *   school_address / village_ward / brc / crc / district / state / pin_code
     *                                                 a demo address in Raipur
     *   udise_code    '22100405102'                   a government school code, invented
     *   teacher_code  'TCH-2024-99'                   invented
     *   apaar_id      '9845-' . rand() . '-' . rand() a child's government academic
     *                                                 account number, RANDOMLY GENERATED
     *                                                 per card
     *   blood_group   $student->blood_group ?? 'B+'   a medical fact, invented when unknown
     *   height_cm 115 / weight_kg 20                  invented measurements
     *
     * The card is an official NEP-2020 progress document, and the same literals were the
     * pre-filled values of the Part A1 edit form, so opening a card and pressing Save wrote
     * the invented UDISE code, blood group and measurements into the database as though the
     * school had entered them.
     *
     * Now: what the database knows is copied in, and what it does not know is left out
     * entirely so the form renders an empty field for the school to fill. A key is omitted
     * rather than set to an empty string, so a teacher's own entry is never overwritten by
     * a blank on the next save.
     *
     * @return array<string, mixed>
     */
    /**
     * The school record and its compliance profile, for the card views to fall back on
     * when a card has no value of its own. Replaces the demo school's name, address and
     * UDISE code, which the views printed as literals.
     *
     * @return array{0: ?School, 1: ?SchoolComplianceProfile}
     */
    private function schoolIdentity(): array
    {
        $school = School::first();
        $compliance = $school
            ? SchoolComplianceProfile::where('school_id', $school->id)->first()
            : null;

        return [$school, $compliance];
    }

    private function generalInfoFor(Student $student): array
    {
        $school = School::find($student->school_id) ?? School::first();
        $compliance = $school
            ? SchoolComplianceProfile::where('school_id', $school->id)->first()
            : null;

        $info = [
            'school_name' => $school?->name,
            'school_address' => $school?->address,
            'udise_code' => $compliance?->udise_code,
            'blood_group' => $student->blood_group,
            'height_cm' => $student->height,
            'weight_kg' => $student->weight,
        ];

        // apaar_id is deliberately not prefilled from students.national_id_number: that
        // column holds a national id, which is a different number, and printing it in the
        // APAAR field would publish a child's national id under the wrong label.
        //
        // village_ward, brc, crc, district, state, pin_code and teacher_code have nowhere
        // to come from in this schema: they are left for the school to enter.
        return array_filter($info, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * Store Bulk Cards for a Class
     */
    public function storeCards(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required|exists:classes,id',
            'student_ids' => 'required|array|min:1',
        ]);

        $classId = $request->school_class_id;
        $term = $request->term ?? 'Full year';
        $studentIds = $request->student_ids;

        // Find framework for this class
        $framework = HpcFramework::whereHas('classes', function ($q) use ($classId) {
            $q->where('classes.id', $classId);
        })->first() ?? HpcFramework::first();

        $session = AcademicSession::where('is_current', 1)->first() ?? AcademicSession::first();
        $sessionId = $session ? $session->id : 1;

        $createdCount = 0;

        foreach ($studentIds as $stuId) {
            $student = Student::find($stuId);
            if (!$student) continue;

            $card = HpcCard::firstOrCreate(
                [
                    'student_id' => $student->id,
                    'school_class_id' => $classId,
                    'term' => $term,
                ],
                [
                    'academic_session_id' => $sessionId,
                    'framework_id' => $framework ? $framework->id : null,
                    'stage' => $framework ? $framework->stage : 'Foundational',
                    'status' => 'draft',
                    'general_info_json' => $this->generalInfoFor($student),
                    // Every card used to be stamped with the same 210/220 days and
                    // 95.4%, whatever the register said — an invented attendance figure
                    // printed on a child's progress card. It is counted from
                    // `attendances` now, and stays null when nothing has been marked.
                    'attendance_json' => $this->attendanceFor($student->id, $sessionId),
                ]
            );

            if ($card->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        return redirect()->route('hpc.cards')->with('success', "{$createdCount} Progress Card(s) generated successfully.");
    }

    /**
     * A student's attendance over an academic session, counted from the register.
     *
     * Follows the convention in App\Services\DashboardMetrics: a day counts as
     * marked when the student has any student attendance row for it, and as present
     * when that row's status is 'present'. The percentage is null — not zero — when
     * nothing has been marked, because "no register kept" and "never attended" are
     * different things and a progress card must not confuse them.
     *
     * The monthly breakdown is keyed by the short month names the card's table uses
     * (Apr…Mar), each holding present/working counts, and a month with nothing marked
     * is absent from the array so the view can print "—" for it.
     *
     * @return array{total_working: int|null, total_present: int|null, percentage: float|null, months: array}
     */
    private function attendanceFor(int $studentId, $sessionId = null): array
    {
        $query = \App\Models\Attendance::where('student_id', $studentId)
            ->where('type', 'student');

        // Bound to the session's dates when it has them, so a card for last year does
        // not count this year's register.
        if ($sessionId) {
            $session = AcademicSession::find($sessionId);
            if ($session && $session->start_date) {
                $query->whereDate('date', '>=', $session->start_date);
            }
            if ($session && $session->end_date) {
                $query->whereDate('date', '<=', $session->end_date);
            }
        }

        // One query for the student's year, grouped in PHP: a date function would
        // have to be written per database engine, and this is at most ~250 rows.
        $rows = $query->get(['date', 'status']);

        $months = [];
        $seen = [];
        $working = 0;
        $present = 0;

        foreach ($rows as $row) {
            $date = $row->date instanceof \DateTimeInterface
                ? $row->date
                : \Carbon\Carbon::parse($row->date);
            $day = $date->format('Y-m-d');

            if (isset($seen[$day])) {
                continue; // one register entry per day decides that day
            }
            $seen[$day] = true;

            $name = $date->format('M');
            $isPresent = $row->status === 'present';

            $months[$name]['working'] = ($months[$name]['working'] ?? 0) + 1;
            $months[$name]['present'] = ($months[$name]['present'] ?? 0) + ($isPresent ? 1 : 0);

            $working++;
            $present += $isPresent ? 1 : 0;
        }

        if ($working === 0) {
            return [
                'total_working' => null,
                'total_present' => null,
                'percentage' => null,
                'months' => [],
            ];
        }

        return [
            'total_working' => $working,
            'total_present' => $present,
            'percentage' => round(($present / $working) * 100, 1),
            'months' => $months,
        ];
    }

    /**
     * The attendance block for a card: what was stored when it was generated, or a
     * fresh count when the card predates that being recorded. Never a literal.
     *
     * @return array{total_working: int|null, total_present: int|null, percentage: float|null}
     */
    private function cardAttendance(HpcCard $card): array
    {
        $stored = $card->attendance_json ?? [];

        if (is_array($stored) && ($stored['total_working'] ?? null) !== null) {
            return [
                'total_working' => $stored['total_working'],
                'total_present' => $stored['total_present'] ?? null,
                'percentage' => $stored['percentage'] ?? null,
                'months' => is_array($stored['months'] ?? null) ? $stored['months'] : [],
            ];
        }

        return $this->attendanceFor((int) $card->student_id, $card->academic_session_id);
    }

    /**
     * View/Edit Individual Card
     */
    public function showCard(Request $request, $id)
    {
        $card = HpcCard::with(['student', 'schoolClass', 'framework'])->findOrFail($id);
        $activePart = $request->query('part', 'A1');
        $setting = HpcCardSetting::first() ?? new HpcCardSetting();
        [$school, $compliance] = $this->schoolIdentity();
        $attendance = $this->cardAttendance($card);

        return view('hpc.show_card', compact('card', 'activePart', 'setting', 'school', 'compliance', 'attendance'));
    }

    /**
     * Update Card Section Data
     */
    public function updateCardSection(Request $request, $id, $section)
    {
        $card = HpcCard::findOrFail($id);

        if ($section === '87' || $section === 'A1') {
            $general = $card->general_info_json ?? [];
            if ($request->has('fields')) {
                foreach ($request->input('fields') as $key => $val) {
                    $general[$key] = $val;
                }
            }
            $card->general_info_json = $general;
        } elseif ($section === 'A2') {
            $card->self_assessment_json = array_merge($card->self_assessment_json ?? [], $request->input('self_assessment', []));
        } elseif ($section === 'A3') {
            $card->peer_assessment_json = array_merge($card->peer_assessment_json ?? [], $request->input('peer_assessment', []));
        } elseif ($section === 'A4') {
            $card->parent_feedback_json = array_merge($card->parent_feedback_json ?? [], $request->input('parent_feedback', []));
        } elseif ($section === 'B') {
            $card->domain_scores_json = array_merge($card->domain_scores_json ?? [], $request->input('domain_scores', []));
        } elseif ($section === 'C') {
            $card->teacher_summary_json = array_merge($card->teacher_summary_json ?? [], $request->input('teacher_summary', []));
        }

        $card->save();

        return redirect()->route('hpc.cards.show', ['id' => $card->id, 'part' => $request->query('part', $section)])
            ->with('success', "Card Section {$section} saved successfully.");
    }

    /**
     * Draft anonymized Part C holistic narrative & areas of growth using Gemini 3.5 Flash-Lite.
     *
     * Student name, admission number, and personal identifiers are NEVER sent externally.
     */
    public function aiDraftSummary(Request $request, $id)
    {
        $card = HpcCard::with(['schoolClass', 'framework'])->findOrFail($id);

        $gemini = app(GeminiClient::class);
        if (!$gemini->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Gemini AI is not enabled yet. Configure it in Admin Panel > Settings > AI Settings.',
            ], 503);
        }

        $user = auth()->user();
        $tracker = app(AiUsageTracker::class);
        if (!$tracker->hasRemainingQuota($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Daily AI token limit reached for your account.',
            ], 429);
        }

        $attendance = $this->cardAttendance($card);
        $anonymized = [
            'class_level' => $card->schoolClass?->name ?? 'School Learner',
            'framework' => $card->framework?->title ?? 'Holistic Progress Card',
            'attendance_percentage' => $attendance['percentage'] ?? null,
            'domain_scores' => $card->domain_scores_json ?? [],
            'self_assessment' => PiiSanitizer::scrub(json_encode($card->self_assessment_json ?? []) ?: '{}'),
            'peer_assessment' => PiiSanitizer::scrub(json_encode($card->peer_assessment_json ?? []) ?: '{}'),
            'parent_feedback' => PiiSanitizer::scrub(json_encode($card->parent_feedback_json ?? []) ?: '{}'),
        ];

        $prompt = implode("\n", [
            'Draft Part C of an NEP-style Holistic Progress Card for one anonymized learner using ONLY the data below.',
            'Refer to the learner neutrally ("The learner demonstrates...") without inventing names, scores, or activities not present in the data.',
            'Return two fields: holistic_remarks (2-3 warm, constructive sentences) and areas_of_growth (2-3 actionable next steps).',
            'Anonymized Card Data: ' . json_encode($anonymized),
        ]);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'holistic_remarks' => ['type' => 'STRING'],
                'areas_of_growth' => ['type' => 'STRING'],
            ],
            'required' => ['holistic_remarks', 'areas_of_growth'],
        ];

        $startedAt = microtime(true);
        try {
            $result = $gemini->generateJson($prompt, $schema, [
                'system_instruction' => 'You are an experienced school educator drafting Holistic Progress Card narratives. Return only valid JSON.',
                'thinking_level' => 'LOW',
                'max_output_tokens' => 800,
            ]);

            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'hpc', 'ai_summary_drafter', $result['model'], $result['usage'], $latencyMs, 'success');

            return response()->json([
                'success' => true,
                'model' => $result['model'],
                'holistic_remarks' => trim((string) ($result['data']['holistic_remarks'] ?? '')),
                'areas_of_growth' => trim((string) ($result['data']['areas_of_growth'] ?? '')),
                'usage' => $tracker->summaryFor($user),
            ]);
        } catch (\Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $tracker->record($user, 'hpc', 'ai_summary_drafter', $gemini->model(), [], $latencyMs, 'error', $e->getMessage());
            Log::warning('HPC AI summary drafter failed', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Could not draft holistic summary right now. Please try again.',
            ], 502);
        }
    }

    /**
     * Review Card (Teacher submitted -> Reviewed)
     */
    public function reviewCard($id)
    {
        $card = HpcCard::findOrFail($id);
        $card->status = 'reviewed';
        $card->reviewed_at = now();
        $card->save();

        return redirect()->back()->with('success', 'Progress Card marked as reviewed.');
    }

    /**
     * Return Card to Teacher with Reason
     */
    public function returnCard(Request $request, $id)
    {
        $card = HpcCard::findOrFail($id);
        $card->status = 'draft';
        $card->return_reason = $request->input('reason', 'Requires revisions before final review.');
        $card->save();

        return redirect()->back()->with('info', 'Progress Card returned to teacher with revision notes.');
    }

    /**
     * Publish Card
     */
    public function publishCard($id)
    {
        $card = HpcCard::findOrFail($id);
        $card->status = 'published';
        $card->published_at = now();
        $card->save();

        return redirect()->back()->with('success', 'Progress Card published and ready to hand out.');
    }

    /**
     * Official Printable Preview View
     */
    public function previewCard($id)
    {
        $card = HpcCard::with(['student', 'schoolClass', 'framework'])->findOrFail($id);
        $setting = HpcCardSetting::first() ?? new HpcCardSetting();
        [$school, $compliance] = $this->schoolIdentity();
        $attendance = $this->cardAttendance($card);

        return view('hpc.preview_card', compact('card', 'setting', 'school', 'compliance', 'attendance'));
    }

    /**
     * Colour Illustrated Keepsake View for Parents
     */
    public function colourCard(Request $request, $id)
    {
        $card = HpcCard::with(['student', 'schoolClass', 'framework'])->findOrFail($id);
        $setting = HpcCardSetting::first() ?? new HpcCardSetting();
        $theme = $request->query('theme', $setting->theme ?? 'playful');
        [$school, $compliance] = $this->schoolIdentity();
        $attendance = $this->cardAttendance($card);

        return view('hpc.colour_card', compact('card', 'setting', 'theme', 'school', 'compliance', 'attendance'));
    }

    /**
     * Card Editions / Frameworks
     */
    public function frameworks()
    {
        $frameworks = HpcFramework::with(['classes'])->get();
        return view('hpc.frameworks', compact('frameworks'));
    }

    /**
     * Framework Detail & Class Assignment
     */
    public function showFramework($id)
    {
        $framework = HpcFramework::with(['classes'])->findOrFail($id);
        $classes = SchoolClass::orderBy('name')->get();
        $assignedClassIds = $framework->classes->pluck('id')->toArray();

        return view('hpc.show_framework', compact('framework', 'classes', 'assignedClassIds'));
    }

    /**
     * Assign Classes to Framework
     */
    public function saveFrameworkClasses(Request $request, $id)
    {
        $framework = HpcFramework::findOrFail($id);
        $classIds = $request->input('school_class_ids', []);

        // Sync to this framework (moves from any other framework)
        $framework->classes()->sync($classIds);

        return redirect()->route('hpc.frameworks.show', $framework->id)
            ->with('success', 'Classes assigned to this card edition successfully.');
    }

    /**
     * Toggle Framework Active/Inactive
     */
    public function toggleFramework($id)
    {
        $framework = HpcFramework::findOrFail($id);
        $framework->is_active = !$framework->is_active;
        $framework->save();

        return redirect()->back()->with('success', 'Framework status updated.');
    }

    /**
     * Card Appearance & Customizer
     */
    public function cardAppearance()
    {
        // No principal_name: it is printed as the signatory on every card, so it is the
        // school's to enter. It used to default to 'Dr. Rajesh Sharma', which meant merely
        // opening this screen created a settings row naming a person who does not exist.
        $setting = HpcCardSetting::first() ?? HpcCardSetting::create([
            'theme' => 'playful',
            'edition_label' => 'PARAKH NEP-2020 Validated',
            'show_radar_chart' => true,
            'show_monthly_attendance' => true,
            'show_health_metrics' => true,
        ]);

        return view('hpc.card_appearance', compact('setting'));
    }

    /**
     * Update Appearance Settings
     */
    public function updateCardAppearance(Request $request)
    {
        $setting = HpcCardSetting::first() ?? new HpcCardSetting();

        if ($request->filled('edition_label')) {
            $setting->edition_label = $request->edition_label;
        }

        if ($request->filled('theme')) {
            $setting->theme = $request->theme;
        }

        if ($request->has('show_radar_chart')) {
            $setting->show_radar_chart = (bool) $request->show_radar_chart;
        }

        if ($request->has('show_monthly_attendance')) {
            $setting->show_monthly_attendance = (bool) $request->show_monthly_attendance;
        }

        if ($request->has('show_health_metrics')) {
            $setting->show_health_metrics = (bool) $request->show_health_metrics;
        }

        if ($request->hasFile('emblem')) {
            $path = $request->file('emblem')->store('branding/hpc_emblems', 'public');
            $setting->emblem_path = $path;
        }

        $setting->save();

        return redirect()->route('hpc.card-appearance')->with('success', 'Appearance configuration saved successfully.');
    }

    /**
     * Delete Emblem
     */
    public function deleteCardEmblem(Request $request)
    {
        $setting = HpcCardSetting::first();
        if ($setting && $setting->emblem_path) {
            Storage::disk('public')->delete($setting->emblem_path);
            $setting->emblem_path = null;
            $setting->save();
        }

        return redirect()->route('hpc.card-appearance')->with('success', 'Emblem removed successfully.');
    }
}

