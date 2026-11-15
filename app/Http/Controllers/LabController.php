<?php

namespace App\Http\Controllers;

use App\Models\ClassroomRoom;
use App\Models\InventoryItem;
use App\Models\LabBatch;
use App\Models\LabBatchStudent;
use App\Models\LabIncident;
use App\Models\LabIssue;
use App\Models\LabItem;
use App\Models\LabProfile;
use App\Models\LabSession;
use App\Models\School;
use App\Models\SchoolAsset;
use App\Models\Section;
use App\Models\Staff;
use App\Models\Student;
use App\Models\Subject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LabController extends Controller
{
    // =========================================================================
    // 1. LAB LIST (Dashboard & Setup)
    // =========================================================================
    public function index(Request $request)
    {
        $school = School::first();
        $kind = $request->query('kind');
        $search = $request->query('q');

        $query = LabProfile::with(['room', 'inchargeStaff']);

        if ($kind && $kind !== 'all') {
            $query->where('lab_kind', $kind);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $labs = $query->orderBy('name')->get();

        // Compute KPIs
        $labsInUse = LabProfile::where('is_active', true)->count();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $practicalsThisMonth = LabSession::whereBetween('session_date', [$startOfMonth, $endOfMonth])->count();
        $openIncidents = LabIncident::where('status', 'open')->count();

        $thirtyDaysAgo = Carbon::now()->subDays(30)->toDateString();
        $activeLabIds = LabProfile::where('is_active', true)->pluck('id');
        $usedLabIds = LabSession::where('session_date', '>=', $thirtyDaysAgo)->pluck('lab_id')->unique();
        $labsUnused30Days = $activeLabIds->diff($usedLabIds)->count();

        // Get rooms and staff for setup modal
        $rooms = ClassroomRoom::orderBy('room_number')->get();
        $staffMembers = Staff::orderBy('first_name')->get();

        // Count open incidents & issues for badge counters
        $totalOpenIncidents = $openIncidents;
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.index', compact(
            'school', 'labs', 'labsInUse', 'practicalsThisMonth', 'openIncidents',
            'labsUnused30Days', 'rooms', 'staffMembers', 'kind', 'search',
            'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'room_id' => 'required',
            'lab_kind' => 'required',
        ]);

        $room = ClassroomRoom::find($request->room_id);
        $name = $request->name ?: ($room ? ($room->name ?: 'Room ' . $room->room_number) : 'New Lab');
        $code = $room ? 'LAB-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $room->room_number), 0, 6)) : 'LAB-' . strtoupper(Str::random(4));

        $lab = LabProfile::create([
            'room_id' => $request->room_id,
            'name' => $name,
            'code' => $code,
            'lab_kind' => $request->lab_kind,
            'incharge_staff_id' => $request->incharge_staff_id ?: null,
            'assistant_staff_id' => $request->assistant_staff_id ?: null,
            'stations_count' => 20,
            'seats_count' => $room->capacity ?? 30,
            'floor' => $room->floor ? 'Floor ' . $room->floor : 'Floor 1',
            'is_active' => true,
        ]);

        return redirect()->route('labs.show', $lab->id)->with('success', "Lab {$lab->name} set up successfully!");
    }

    public function show(Request $request, $id)
    {
        $school = School::first();
        $lab = LabProfile::with(['room', 'inchargeStaff', 'assistantStaff'])->findOrFail($id);
        $tab = $request->query('tab', 'overview');

        // Overview stats
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $practicalsThisMonth = LabSession::where('lab_id', $id)
            ->whereBetween('session_date', [$startOfMonth, $endOfMonth])
            ->count();

        $lastSession = LabSession::where('lab_id', $id)->latest('session_date')->first();
        $lastPracticalDate = $lastSession ? Carbon::parse($lastSession->session_date)->format('d M Y') : null;

        $studentVisitsThisMonth = LabSession::where('lab_id', $id)
            ->whereBetween('session_date', [$startOfMonth, $endOfMonth])
            ->sum('present_count');

        $openIncidentsCount = LabIncident::where('lab_id', $id)->where('status', 'open')->count();

        // Subjects list
        $subjectNames = [];
        if ($lab->subject_ids && is_array($lab->subject_ids)) {
            $subjectNames = Subject::whereIn('id', $lab->subject_ids)->pluck('name')->toArray();
        }

        // Today's sessions
        $todaySessions = LabSession::where('lab_id', $id)
            ->where('session_date', Carbon::today()->toDateString())
            ->with(['section', 'batch', 'teacher', 'subject'])
            ->get();

        // Tab Data
        $equipment = LabItem::where('lab_id', $id)->orderBy('name')->get();
        $sessions = LabSession::where('lab_id', $id)->with(['section', 'batch', 'teacher', 'subject'])->latest('session_date')->get();
        $incidents = LabIncident::where('lab_id', $id)->latest('occurred_at')->get();

        // Available assets and inventory items for adding
        $availableAssets = SchoolAsset::orderBy('name')->get();
        $availableInventory = InventoryItem::orderBy('name')->get();

        // Badges
        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.show', compact(
            'school', 'lab', 'tab', 'practicalsThisMonth', 'lastPracticalDate',
            'studentVisitsThisMonth', 'openIncidentsCount', 'subjectNames',
            'todaySessions', 'equipment', 'sessions', 'incidents',
            'availableAssets', 'availableInventory', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function edit($id)
    {
        $school = School::first();
        $lab = LabProfile::findOrFail($id);
        $staffMembers = Staff::orderBy('first_name')->get();
        $subjects = Subject::orderBy('name')->get();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.edit', compact('school', 'lab', 'staffMembers', 'subjects', 'totalOpenIncidents', 'totalOutIssues'));
    }

    public function update(Request $request, $id)
    {
        $lab = LabProfile::findOrFail($id);
        $lab->update([
            'name' => $request->name ?: $lab->name,
            'lab_kind' => $request->lab_kind ?: $lab->lab_kind,
            'subject_ids' => $request->subject_ids ?: [],
            'incharge_staff_id' => $request->incharge_staff_id ?: null,
            'assistant_staff_id' => $request->assistant_staff_id ?: null,
            'notes' => $request->notes,
            'safety_rules' => $request->safety_rules,
        ]);

        return redirect()->route('labs.show', $lab->id)->with('success', 'Lab profile updated successfully!');
    }

    public function toggleActive($id)
    {
        $lab = LabProfile::findOrFail($id);
        $lab->is_active = !$lab->is_active;
        $lab->save();

        $msg = $lab->is_active ? "Lab {$lab->name} is now active." : "Lab {$lab->name} has been switched off.";
        return redirect()->back()->with('success', $msg);
    }

    public function rules($id)
    {
        $school = School::first();
        $lab = LabProfile::with('room')->findOrFail($id);
        return view('labs.rules', compact('school', 'lab'));
    }

    // =========================================================================
    // 2. LAB ITEMS / EQUIPMENT ACTIONS
    // =========================================================================
    public function itemsStore(Request $request, $id)
    {
        $lab = LabProfile::findOrFail($id);

        if ($request->filled('asset_id')) {
            $asset = SchoolAsset::findOrFail($request->asset_id);
            LabItem::create([
                'lab_id' => $lab->id,
                'asset_id' => $asset->id,
                'name' => $asset->name,
                'item_type' => 'equipment',
                'station_no' => $request->station_no,
                'condition' => $asset->condition ?? 'Good',
                'status' => 'In Use',
                'qty' => 1,
                'unit' => 'pcs',
            ]);
        } elseif ($request->filled('inventory_item_id')) {
            $inv = InventoryItem::findOrFail($request->inventory_item_id);
            LabItem::create([
                'lab_id' => $lab->id,
                'inventory_item_id' => $inv->id,
                'name' => $inv->name,
                'item_type' => 'consumable',
                'station_no' => $request->station_no ?? 'Store',
                'condition' => 'Good',
                'status' => 'In Use',
                'qty' => $request->qty ?? 10,
                'stock_in_store' => $inv->stock_quantity ?? 20,
                'unit' => $inv->unit ?? 'pcs',
            ]);
        }

        return redirect()->route('labs.show', ['id' => $id, 'tab' => 'equipment'])->with('success', 'Item added to lab successfully!');
    }

    public function itemsUpdate(Request $request, $id, $itemId)
    {
        $item = LabItem::where('lab_id', $id)->findOrFail($itemId);
        $item->update([
            'station_no' => $request->station_no ?: $item->station_no,
            'qty' => $request->qty ?: $item->qty,
            'notes' => $request->notes,
        ]);

        return redirect()->route('labs.show', ['id' => $id, 'tab' => 'equipment'])->with('success', 'Item updated successfully!');
    }

    public function itemsDestroy($id, $itemId)
    {
        $item = LabItem::where('lab_id', $id)->findOrFail($itemId);
        $item->delete();

        return redirect()->route('labs.show', ['id' => $id, 'tab' => 'equipment'])->with('success', 'Item removed from lab.');
    }

    // =========================================================================
    // 3. LAB BATCHES
    // =========================================================================
    public function batches(Request $request)
    {
        $school = School::first();
        $labs = LabProfile::where('is_active', true)->orderBy('name')->get();
        $sections = Section::with('class')->orderBy('name')->get();

        $selectedLabId = $request->query('lab', $labs->first()->id ?? null);
        $selectedSectionId = $request->query('section');

        $selectedLab = $selectedLabId ? LabProfile::find($selectedLabId) : null;
        $selectedSection = $selectedSectionId ? Section::with('class')->find($selectedSectionId) : null;

        $students = [];
        $batches = [];
        $studentAssignments = [];
        $studentsOnRoll = 0;
        $stationsInLab = $selectedLab->stations_count ?? 20;
        $batchesCount = 0;
        $studentsInBatchCount = 0;

        if ($selectedLabId && $selectedSectionId) {
            $students = Student::where('section_id', $selectedSectionId)->where('status', 'active')->orderBy('roll_number')->get();
            $studentsOnRoll = $students->count();

            $batches = LabBatch::where('lab_id', $selectedLabId)
                ->where('section_id', $selectedSectionId)
                ->orderBy('name')
                ->get();
            $batchesCount = $batches->count();

            $assignments = LabBatchStudent::where('lab_id', $selectedLabId)
                ->where('section_id', $selectedSectionId)
                ->get();

            foreach ($assignments as $a) {
                $studentAssignments[$a->student_id] = [
                    'batch_id' => $a->lab_batch_id,
                    'station_no' => $a->station_no,
                ];
                if ($a->lab_batch_id) {
                    $studentsInBatchCount++;
                }
            }
        }

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.batches', compact(
            'school', 'labs', 'sections', 'selectedLabId', 'selectedSectionId',
            'selectedLab', 'selectedSection', 'students', 'batches',
            'studentAssignments', 'studentsOnRoll', 'stationsInLab',
            'batchesCount', 'studentsInBatchCount', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function batchesSplit(Request $request, $id)
    {
        $request->validate([
            'section_id' => 'required',
            'count' => 'required|integer|min:1|max:10',
        ]);

        $labId = $id;
        $sectionId = $request->section_id;
        $count = (int)$request->count;
        $assignStations = $request->has('stations');

        // Create batches if not exist
        $batchLetters = ['A', 'B', 'C', 'D', 'E', 'F'];
        $createdBatches = [];

        for ($i = 0; $i < $count; $i++) {
            $letter = $batchLetters[$i] ?? chr(65 + $i);
            $batch = LabBatch::firstOrCreate([
                'lab_id' => $labId,
                'section_id' => $sectionId,
                'name' => "Batch {$letter}",
            ]);
            $createdBatches[] = $batch;
        }

        // Get students and split evenly
        $students = Student::where('section_id', $sectionId)->where('status', 'active')->orderBy('roll_number')->get();

        foreach ($students as $index => $student) {
            $batchIndex = $index % $count;
            $batch = $createdBatches[$batchIndex];
            $stationNo = $assignStations ? strval($index + 1) : null;

            LabBatchStudent::updateOrCreate(
                [
                    'lab_id' => $labId,
                    'section_id' => $sectionId,
                    'student_id' => $student->id,
                ],
                [
                    'lab_batch_id' => $batch->id,
                    'station_no' => $stationNo,
                ]
            );
        }

        return redirect()->route('labs.batches', ['lab' => $labId, 'section' => $sectionId])
            ->with('success', "Split {$students->count()} students across {$count} batches successfully!");
    }

    public function batchesSave(Request $request, $id)
    {
        $sectionId = $request->section_id;
        $seats = $request->seat ?? [];

        foreach ($seats as $studentId => $data) {
            LabBatchStudent::updateOrCreate(
                [
                    'lab_id' => $id,
                    'section_id' => $sectionId,
                    'student_id' => $studentId,
                ],
                [
                    'lab_batch_id' => !empty($data['batch']) ? $data['batch'] : null,
                    'station_no' => $data['station'] ?? null,
                ]
            );
        }

        return redirect()->route('labs.batches', ['lab' => $id, 'section' => $sectionId])
            ->with('success', 'Batch assignments saved successfully!');
    }

    public function batchesAdd(Request $request, $id)
    {
        $sectionId = $request->section_id;
        $existingCount = LabBatch::where('lab_id', $id)->where('section_id', $sectionId)->count();
        $letter = chr(65 + $existingCount);

        LabBatch::create([
            'lab_id' => $id,
            'section_id' => $sectionId,
            'name' => "Batch {$letter}",
        ]);

        return redirect()->route('labs.batches', ['lab' => $id, 'section' => $sectionId])
            ->with('success', "Batch {$letter} added!");
    }

    public function batchesDestroy($id)
    {
        $batch = LabBatch::findOrFail($id);
        $labId = $batch->lab_id;
        $sectionId = $batch->section_id;

        LabBatchStudent::where('lab_batch_id', $batch->id)->update(['lab_batch_id' => null]);
        $batch->delete();

        return redirect()->route('labs.batches', ['lab' => $labId, 'section' => $sectionId])
            ->with('success', 'Batch deleted.');
    }

    // =========================================================================
    // 4. PRACTICAL REGISTER (Sessions)
    // =========================================================================
    public function sessions(Request $request)
    {
        $school = School::first();
        $labs = LabProfile::orderBy('name')->get();
        $sections = Section::with('class')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Staff::orderBy('first_name')->get();

        $query = LabSession::with(['lab', 'section', 'batch', 'subject', 'teacher']);

        if ($request->filled('lab')) {
            $query->where('lab_id', $request->lab);
        }
        if ($request->filled('section')) {
            $query->where('section_id', $request->section);
        }
        if ($request->filled('subject')) {
            $query->where('subject_id', $request->subject);
        }
        if ($request->filled('teacher')) {
            $query->where('staff_id', $request->teacher);
        }
        if ($request->filled('from')) {
            $query->where('session_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->where('session_date', '<=', $request->to);
        }

        $sessions = $query->latest('session_date')->paginate(30);

        // Stats
        $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
        $endOfWeek = Carbon::now()->endOfWeek()->toDateString();
        $startOfMonth = Carbon::now()->startOfMonth()->toDateString();
        $endOfMonth = Carbon::now()->endOfMonth()->toDateString();

        $practicalsThisWeek = LabSession::whereBetween('session_date', [$startOfWeek, $endOfWeek])->count();
        $practicalsThisMonth = LabSession::whereBetween('session_date', [$startOfMonth, $endOfMonth])->count();
        $studentVisitsThisMonth = LabSession::whereBetween('session_date', [$startOfMonth, $endOfMonth])->sum('present_count');
        $labsUsedThisMonth = LabSession::whereBetween('session_date', [$startOfMonth, $endOfMonth])->pluck('lab_id')->unique()->count();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.sessions', compact(
            'school', 'labs', 'sections', 'subjects', 'teachers', 'sessions',
            'practicalsThisWeek', 'practicalsThisMonth', 'studentVisitsThisMonth',
            'labsUsedThisMonth', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function sessionsCreate(Request $request)
    {
        $school = School::first();
        $labs = LabProfile::where('is_active', true)->orderBy('name')->get();
        $sections = Section::with('class')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Staff::orderBy('first_name')->get();

        $selectedLabId = $request->query('lab', $labs->first()->id ?? null);
        $batches = $selectedLabId ? LabBatch::where('lab_id', $selectedLabId)->get() : collect();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.sessions_create', compact(
            'school', 'labs', 'sections', 'subjects', 'teachers', 'selectedLabId',
            'batches', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function sessionsStore(Request $request)
    {
        $request->validate([
            'lab_profile_id' => 'required',
            'session_date' => 'required|date',
            'experiment' => 'required',
        ]);

        $section = $request->section_id ? Section::with('class')->find($request->section_id) : null;
        $subject = $request->subject_id ? Subject::find($request->subject_id) : null;
        $batch = $request->lab_batch_id ? LabBatch::find($request->lab_batch_id) : null;

        LabSession::create([
            'lab_id' => $request->lab_profile_id,
            'session_date' => $request->session_date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'section_id' => $request->section_id ?: null,
            'lab_batch_id' => $request->lab_batch_id ?: null,
            'subject_id' => $request->subject_id ?: null,
            'staff_id' => $request->staff_id ?: null,
            'experiment' => $request->experiment,
            'present_count' => (int)$request->present_count ?: 0,
            'notes' => $request->notes,
            // Compatibility
            'class_name' => $section ? ($section->class->name ?? '') . ' (' . $section->name . ')' : null,
            'subject_name' => $subject ? $subject->name : null,
            'topic' => $request->experiment,
            'batch_name' => $batch ? $batch->name : null,
        ]);

        return redirect()->route('labs.sessions')->with('success', 'Practical logged successfully!');
    }

    public function sessionsEdit($id)
    {
        $school = School::first();
        $session = LabSession::findOrFail($id);
        $labs = LabProfile::where('is_active', true)->orderBy('name')->get();
        $sections = Section::with('class')->orderBy('name')->get();
        $subjects = Subject::orderBy('name')->get();
        $teachers = Staff::orderBy('first_name')->get();
        $batches = LabBatch::where('lab_id', $session->lab_id)->get();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.sessions_edit', compact(
            'school', 'session', 'labs', 'sections', 'subjects', 'teachers', 'batches',
            'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function sessionsUpdate(Request $request, $id)
    {
        $session = LabSession::findOrFail($id);
        $section = $request->section_id ? Section::with('class')->find($request->section_id) : null;
        $subject = $request->subject_id ? Subject::find($request->subject_id) : null;
        $batch = $request->lab_batch_id ? LabBatch::find($request->lab_batch_id) : null;

        $session->update([
            'lab_id' => $request->lab_profile_id ?: $session->lab_id,
            'session_date' => $request->session_date,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'section_id' => $request->section_id ?: null,
            'lab_batch_id' => $request->lab_batch_id ?: null,
            'subject_id' => $request->subject_id ?: null,
            'staff_id' => $request->staff_id ?: null,
            'experiment' => $request->experiment,
            'present_count' => (int)$request->present_count ?: 0,
            'notes' => $request->notes,
            'class_name' => $section ? ($section->class->name ?? '') . ' (' . $section->name . ')' : $session->class_name,
            'subject_name' => $subject ? $subject->name : $session->subject_name,
            'topic' => $request->experiment,
            'batch_name' => $batch ? $batch->name : $session->batch_name,
        ]);

        return redirect()->route('labs.sessions')->with('success', 'Practical updated successfully!');
    }

    public function sessionsDestroy($id)
    {
        $session = LabSession::findOrFail($id);
        $session->delete();

        return redirect()->route('labs.sessions')->with('success', 'Practical removed.');
    }

    // =========================================================================
    // 5. LAB ISSUE DESK
    // =========================================================================
    public function issues(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'out');
        $q = $request->query('q');
        $labFilter = $request->query('lab');
        $toFilter = $request->query('to');

        $query = LabIssue::with(['lab', 'labItem', 'student', 'staff', 'section', 'batch']);

        if ($tab === 'overdue') {
            $query->where('status', 'overdue')
                  ->orWhere(function ($sq) {
                      $sq->where('status', 'out')->where('due_back_on', '<', Carbon::today()->toDateString());
                  });
        } elseif ($tab === 'settled') {
            $query->where('status', 'settled');
        } else {
            $query->where('status', 'out');
        }

        if ($labFilter) {
            $query->where('lab_id', $labFilter);
        }

        if ($q) {
            $query->where(function ($subq) use ($q) {
                $subq->where('slip_no', 'like', "%{$q}%")
                     ->orWhereHas('labItem', function ($iq) use ($q) {
                         $iq->where('name', 'like', "%{$q}%");
                     });
            });
        }

        $issues = $query->latest('issued_at')->paginate(25);

        // Stats
        $thirtyDaysAgo = Carbon::now()->subDays(30)->toDateString();

        $itemsOutNow = LabIssue::where('status', 'out')->sum('qty_issued');
        $outSlipsCount = LabIssue::where('status', 'out')->pluck('slip_no')->unique()->count();
        $overdueCount = LabIssue::where('due_back_on', '<', Carbon::today()->toDateString())->where('status', 'out')->count();
        $damaged30Days = LabIssue::where('settled_at', '>=', $thirtyDaysAgo)->sum('qty_damaged');
        $lost30Days = LabIssue::where('settled_at', '>=', $thirtyDaysAgo)->sum('qty_lost');

        $labs = LabProfile::orderBy('name')->get();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.issues', compact(
            'school', 'tab', 'q', 'labFilter', 'toFilter', 'issues', 'labs',
            'itemsOutNow', 'outSlipsCount', 'overdueCount', 'damaged30Days',
            'lost30Days', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function issuesCreate(Request $request)
    {
        $school = School::first();
        $labs = LabProfile::where('is_active', true)->orderBy('name')->get();
        $selectedLabId = $request->query('lab', $labs->first()->id ?? null);
        $selectedLab = $selectedLabId ? LabProfile::find($selectedLabId) : null;

        $items = $selectedLabId ? LabItem::where('lab_id', $selectedLabId)->orderBy('name')->get() : collect();
        $sections = Section::with('class')->orderBy('name')->get();
        $students = Student::where('status', 'active')->orderBy('first_name')->get();
        $staffMembers = Staff::orderBy('first_name')->get();
        $batches = $selectedLabId ? LabBatch::where('lab_id', $selectedLabId)->get() : collect();
        $recentSessions = $selectedLabId ? LabSession::where('lab_id', $selectedLabId)->latest('session_date')->take(10)->get() : collect();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.issues_create', compact(
            'school', 'labs', 'selectedLabId', 'selectedLab', 'items', 'sections',
            'students', 'staffMembers', 'batches', 'recentSessions',
            'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function issuesStore(Request $request)
    {
        $request->validate([
            'lab_profile_id' => 'required',
            'due_back_on' => 'required|date',
            'to_type' => 'required',
        ]);

        $slipNo = 'LI-' . strtoupper(Str::random(6));
        $lines = $request->lines ?? [];
        $issuedCount = 0;

        foreach ($lines as $itemId => $qty) {
            $qty = (int)$qty;
            if ($qty > 0) {
                $item = LabItem::find($itemId);
                if ($item) {
                    LabIssue::create([
                        'slip_no' => $slipNo,
                        'lab_id' => $request->lab_profile_id,
                        'lab_item_id' => $item->id,
                        'to_type' => $request->to_type,
                        'student_id' => $request->to_type === 'student' ? $request->student_id : null,
                        'staff_id' => $request->to_type === 'staff' ? $request->staff_id : null,
                        'section_id' => $request->to_type === 'section' ? $request->section_id : null,
                        'lab_batch_id' => $request->to_type === 'batch' ? $request->batch_id : null,
                        'lab_session_id' => $request->lab_session_id ?: null,
                        'qty_issued' => $qty,
                        'issued_at' => Carbon::today()->toDateString(),
                        'due_back_on' => $request->due_back_on,
                        'status' => 'out',
                        'notes' => $request->notes,
                    ]);

                    $item->increment('out_now_qty', $qty);
                    $issuedCount++;
                }
            }
        }

        return redirect()->route('labs.issues', ['tab' => 'out'])
            ->with('success', "Issued {$issuedCount} item line(s) on slip {$slipNo}!");
    }

    public function issuesReceiveAll(Request $request, $slipNo)
    {
        $issues = LabIssue::where('slip_no', $slipNo)->where('status', '!=', 'settled')->get();

        foreach ($issues as $issue) {
            $issue->update([
                'status' => 'settled',
                'qty_returned' => $issue->qty_issued,
                'settled_at' => Carbon::now(),
            ]);

            if ($issue->labItem) {
                $issue->labItem->decrement('out_now_qty', min($issue->qty_issued, $issue->labItem->out_now_qty));
            }
        }

        return redirect()->back()->with('success', "Slip {$slipNo} fully settled!");
    }

    public function issuesReceive(Request $request, $id)
    {
        $issue = LabIssue::findOrFail($id);

        $returned = (int)$request->input('returned', 0);
        $consumed = (int)$request->input('consumed', 0);
        $damaged = (int)$request->input('damaged', 0);
        $lost = (int)$request->input('lost', 0);

        $issue->update([
            'qty_returned' => $returned,
            'qty_consumed' => $consumed,
            'qty_damaged' => $damaged,
            'qty_lost' => $lost,
            'notes' => $request->note ?: $issue->notes,
            'raise_repair' => $request->has('raise_repair'),
            'status' => 'settled',
            'settled_at' => Carbon::now(),
        ]);

        if ($issue->labItem) {
            $issue->labItem->decrement('out_now_qty', min($issue->qty_issued, $issue->labItem->out_now_qty));
        }

        return redirect()->back()->with('success', 'Item received and recorded!');
    }

    // =========================================================================
    // 6. LAB INCIDENTS
    // =========================================================================
    public function incidents(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'open');
        $severityFilter = $request->query('severity');
        $typeFilter = $request->query('type');
        $labFilter = $request->query('lab');

        $query = LabIncident::with('lab');

        if ($tab === 'closed') {
            $query->where('status', 'closed');
        } else {
            $query->where('status', 'open');
        }

        if ($severityFilter) {
            $query->where('severity', $severityFilter);
        }
        if ($typeFilter) {
            $query->where('type', $typeFilter);
        }
        if ($labFilter) {
            $query->where('lab_id', $labFilter);
        }

        $incidents = $query->latest('occurred_at')->paginate(20);

        // Stats
        $ninetyDaysAgo = Carbon::now()->subDays(90)->toDateString();

        $openCount = LabIncident::where('status', 'open')->count();
        $seriousAndOpenCount = LabIncident::where('status', 'open')->where('severity', 'serious')->count();
        $injuries90Days = LabIncident::where('type', 'injury')->where('occurred_at', '>=', $ninetyDaysAgo)->count();
        $incidents90Days = LabIncident::where('occurred_at', '>=', $ninetyDaysAgo)->count();

        $closedCount = LabIncident::where('status', 'closed')->count();
        $labs = LabProfile::orderBy('name')->get();

        $totalOpenIncidents = $openCount;
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.incidents', compact(
            'school', 'tab', 'incidents', 'openCount', 'seriousAndOpenCount',
            'injuries90Days', 'incidents90Days', 'closedCount', 'labs',
            'severityFilter', 'typeFilter', 'labFilter',
            'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    public function incidentsReport()
    {
        $school = School::first();
        $labs = LabProfile::where('is_active', true)->orderBy('name')->get();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.incidents_report', compact('school', 'labs', 'totalOpenIncidents', 'totalOutIssues'));
    }

    public function incidentsStore(Request $request)
    {
        $request->validate([
            'lab_profile_id' => 'required',
            'occurred_at' => 'required',
            'severity' => 'required',
            'type' => 'required',
            'title' => 'required|max:255',
        ]);

        $incidentNo = 'INC-' . str_pad(LabIncident::count() + 1, 4, '0', STR_PAD_LEFT);

        $incident = LabIncident::create([
            'incident_no' => $incidentNo,
            'lab_id' => $request->lab_profile_id,
            'occurred_at' => $request->occurred_at,
            'severity' => $request->severity,
            'type' => $request->type,
            'title' => $request->title,
            'description' => $request->description,
            'people_involved' => $request->people_involved,
            'action_taken' => $request->action_taken,
            'status' => 'open',
        ]);

        return redirect()->route('labs.incidents.show', $incident->id)
            ->with('success', "Incident {$incident->incident_no} logged successfully!");
    }

    public function incidentsShow($id)
    {
        $school = School::first();
        $incident = LabIncident::with(['lab', 'closedByStaff'])->findOrFail($id);

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.incidents_show', compact('school', 'incident', 'totalOpenIncidents', 'totalOutIssues'));
    }

    public function incidentsClose(Request $request, $id)
    {
        $incident = LabIncident::findOrFail($id);
        $incident->update([
            'status' => 'closed',
            'closed_at' => Carbon::now(),
            'closing_note' => $request->closing_note,
        ]);

        return redirect()->back()->with('success', "Incident {$incident->incident_no} closed.");
    }

    // =========================================================================
    // 7. LAB REPORTS
    // =========================================================================
    public function reports(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'labs');
        $range = $request->query('range', 'month');
        $labFilter = $request->query('lab');

        // Determine date range
        $today = Carbon::today();
        if ($range === 'last_month') {
            $from = Carbon::now()->subMonth()->startOfMonth()->toDateString();
            $to = Carbon::now()->subMonth()->endOfMonth()->toDateString();
        } elseif ($range === 'session') {
            $from = Carbon::now()->startOfYear()->toDateString();
            $to = Carbon::now()->endOfYear()->toDateString();
        } elseif ($range === 'custom') {
            $from = $request->query('from', $today->copy()->startOfMonth()->toDateString());
            $to = $request->query('to', $today->copy()->endOfMonth()->toDateString());
        } else { // month
            $from = $today->copy()->startOfMonth()->toDateString();
            $to = $today->copy()->endOfMonth()->toDateString();
        }

        // CSV Export logic
        if ($request->query('export') === 'sessions') {
            return $this->exportSessionsCsv($from, $to, $labFilter);
        } elseif ($request->query('export') === 'breakage') {
            return $this->exportBreakageCsv($from, $to, $labFilter);
        }

        // Report KPI stats
        $practicalsQuery = LabSession::whereBetween('session_date', [$from, $to]);
        if ($labFilter) $practicalsQuery->where('lab_id', $labFilter);
        $totalPracticals = $practicalsQuery->count();
        $totalStudentVisits = $practicalsQuery->sum('present_count');

        $breakageQuery = LabIssue::whereBetween('settled_at', [$from, $to]);
        if ($labFilter) $breakageQuery->where('lab_id', $labFilter);
        $totalBreakageLost = $breakageQuery->sum('qty_damaged') + $breakageQuery->sum('qty_lost');

        // Tab Data
        $labsData = [];
        $classesData = [];
        $teachersData = [];
        $incidentsData = [];
        $breakageData = [];

        if ($tab === 'labs') {
            $labs = LabProfile::when($labFilter, fn($q) => $q->where('id', $labFilter))->orderBy('name')->get();
            foreach ($labs as $l) {
                $pCount = LabSession::where('lab_id', $l->id)->whereBetween('session_date', [$from, $to])->count();
                $visits = LabSession::where('lab_id', $l->id)->whereBetween('session_date', [$from, $to])->sum('present_count');
                $lastP = LabSession::where('lab_id', $l->id)->latest('session_date')->first();
                $labsData[] = [
                    'lab' => $l,
                    'practicals' => $pCount,
                    'periods' => 0,
                    'hours' => round($pCount * 0.75, 1),
                    'visits' => $visits,
                    'last_practical' => $lastP ? Carbon::parse($lastP->session_date)->format('d M Y') : '—',
                ];
            }
        } elseif ($tab === 'classes') {
            $sections = Section::with('class')->get();
            foreach ($sections as $sec) {
                $sSessions = LabSession::where('section_id', $sec->id)->whereBetween('session_date', [$from, $to]);
                if ($labFilter) $sSessions->where('lab_id', $labFilter);
                $pCount = $sSessions->count();
                if ($pCount > 0) {
                    $visits = $sSessions->sum('present_count');
                    $lastP = (clone $sSessions)->latest('session_date')->first();
                    $classesData[] = [
                        'section' => $sec,
                        'practicals' => $pCount,
                        'visits' => $visits,
                        'last_practical' => $lastP ? Carbon::parse($lastP->session_date)->format('d M Y') : '—',
                    ];
                }
            }
        } elseif ($tab === 'teachers') {
            $teachers = Staff::orderBy('first_name')->get();
            foreach ($teachers as $t) {
                $tSessions = LabSession::where('staff_id', $t->id)->whereBetween('session_date', [$from, $to]);
                if ($labFilter) $tSessions->where('lab_id', $labFilter);
                $pCount = $tSessions->count();
                if ($pCount > 0) {
                    $labsUsed = (clone $tSessions)->pluck('lab_id')->unique()->count();
                    $visits = $tSessions->sum('present_count');
                    $lastP = (clone $tSessions)->latest('session_date')->first();
                    $teachersData[] = [
                        'teacher' => $t,
                        'practicals' => $pCount,
                        'labs_used' => $labsUsed,
                        'visits' => $visits,
                        'last_practical' => $lastP ? Carbon::parse($lastP->session_date)->format('d M Y') : '—',
                    ];
                }
            }
        } elseif ($tab === 'incidents') {
            $labs = LabProfile::when($labFilter, fn($q) => $q->where('id', $labFilter))->orderBy('name')->get();
            foreach ($labs as $l) {
                $inc = LabIncident::where('lab_id', $l->id)->whereBetween('occurred_at', [$from, $to]);
                $minor = (clone $inc)->where('severity', 'minor')->count();
                $moderate = (clone $inc)->where('severity', 'moderate')->count();
                $serious = (clone $inc)->where('severity', 'serious')->count();
                $open = (clone $inc)->where('status', 'open')->count();
                if ($minor > 0 || $moderate > 0 || $serious > 0 || $open > 0) {
                    $incidentsData[] = [
                        'lab' => $l,
                        'minor' => $minor ?: '—',
                        'moderate' => $moderate ?: '—',
                        'serious' => $serious ?: '—',
                        'open' => $open ?: '—',
                    ];
                }
            }
        } elseif ($tab === 'breakage') {
            $items = LabItem::with('lab')->when($labFilter, fn($q) => $q->where('lab_id', $labFilter))->get();
            foreach ($items as $item) {
                $issues = LabIssue::where('lab_item_id', $item->id)->whereBetween('issued_at', [$from, $to])->get();
                $issued = $issues->sum('qty_issued');
                if ($issued > 0) {
                    $returned = $issues->sum('qty_returned');
                    $consumed = $issues->sum('qty_consumed');
                    $damaged = $issues->sum('qty_damaged');
                    $lost = $issues->sum('qty_lost');
                    $stillOut = $issues->where('status', 'out')->sum('qty_issued');
                    $breakageData[] = [
                        'item' => $item,
                        'lab' => $item->lab,
                        'issued' => $issued,
                        'returned' => $returned ?: '—',
                        'consumed' => $consumed ?: '—',
                        'damaged' => $damaged ?: '—',
                        'lost' => $lost ?: '—',
                        'still_out' => $stillOut ?: '—',
                    ];
                }
            }
        }

        $allLabs = LabProfile::orderBy('name')->get();

        $totalOpenIncidents = LabIncident::where('status', 'open')->count();
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.reports', compact(
            'school', 'tab', 'range', 'from', 'to', 'labFilter', 'allLabs',
            'totalPracticals', 'totalStudentVisits', 'totalBreakageLost',
            'labsData', 'classesData', 'teachersData', 'incidentsData', 'breakageData',
            'totalOpenIncidents', 'totalOutIssues'
        ));
    }

    protected function exportSessionsCsv($from, $to, $labFilter)
    {
        $filename = 'lab_practicals_' . date('Ymd_His') . '.csv';
        $sessions = LabSession::with(['lab', 'section.class', 'batch', 'teacher', 'subject'])
            ->whereBetween('session_date', [$from, $to])
            ->when($labFilter, fn($q) => $q->where('lab_id', $labFilter))
            ->latest('session_date')
            ->get();

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($sessions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Date', 'Time', 'Lab', 'Class', 'Batch', 'Subject', 'Teacher', 'Experiment', 'Present Count', 'Notes']);
            foreach ($sessions as $s) {
                fputcsv($handle, [
                    $s->id,
                    $s->session_date->format('Y-m-d'),
                    $s->start_time . ' - ' . $s->end_time,
                    $s->lab->name ?? '',
                    ($s->section->class->name ?? '') . ' (' . ($s->section->name ?? '') . ')',
                    $s->batch->name ?? '',
                    $s->subject->name ?? '',
                    $s->teacher ? $s->teacher->first_name . ' ' . $s->teacher->last_name : '',
                    $s->experiment,
                    $s->present_count,
                    $s->notes,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function exportBreakageCsv($from, $to, $labFilter)
    {
        $filename = 'lab_breakage_' . date('Ymd_His') . '.csv';
        $issues = LabIssue::with(['lab', 'labItem'])
            ->whereBetween('settled_at', [$from, $to])
            ->when($labFilter, fn($q) => $q->where('lab_id', $labFilter))
            ->where(function ($q) {
                $q->where('qty_damaged', '>', 0)->orWhere('qty_lost', '>', 0);
            })
            ->get();

        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename={$filename}",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($issues) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Slip No', 'Lab', 'Item', 'Qty Damaged', 'Qty Lost', 'Settled Date', 'Notes']);
            foreach ($issues as $i) {
                fputcsv($handle, [
                    $i->slip_no,
                    $i->lab->name ?? '',
                    $i->labItem->name ?? '',
                    $i->qty_damaged,
                    $i->qty_lost,
                    $i->settled_at ? $i->settled_at->format('Y-m-d') : '',
                    $i->notes,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    // =========================================================================
    // 8. LAB GUIDE
    // =========================================================================
    public function guide()
    {
        $school = School::first();
        $labsCount = LabProfile::where('is_active', true)->count();
        $practicalsCount = LabSession::count();
        $openIncidentsCount = LabIncident::where('status', 'open')->count();
        $itemsOutCount = LabIssue::where('status', 'out')->sum('qty_issued');

        $totalOpenIncidents = $openIncidentsCount;
        $totalOutIssues = LabIssue::whereIn('status', ['out', 'overdue'])->count();

        return view('labs.guide', compact(
            'school', 'labsCount', 'practicalsCount', 'openIncidentsCount',
            'itemsOutCount', 'totalOpenIncidents', 'totalOutIssues'
        ));
    }
}

