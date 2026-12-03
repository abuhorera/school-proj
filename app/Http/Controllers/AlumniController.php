<?php

namespace App\Http\Controllers;

use App\Models\Alumnus;
use App\Models\AlumniEvent;
use App\Models\AlumniEventRsvp;
use App\Models\AlumniSetting;
use App\Models\Student;
use App\Models\School;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AlumniController extends Controller
{
    private function getSettings()
    {
        return AlumniSetting::firstOrCreate(
            ['school_id' => 1],
            ['include_leavers' => false, 'last_synced_at' => now()]
        );
    }

    // ── DASHBOARD ──────────────────────────────────────────────────────────
    public function dashboard(Request $request)
    {
        $school = School::first();
        $settings = $this->getSettings();

        $totalAlumni = Alumnus::where('status', 'active')->count();
        $batches = Alumnus::where('status', 'active')->whereNotNull('batch_year')->distinct()->pluck('batch_year')->sortDesc();
        $totalBatches = $batches->count();
        // The most recent batch on record, rather than a year hard-coded in the source.
        $currentBatchYear = $batches->first();
        $currentBatchCount = $currentBatchYear
            ? Alumnus::where('status', 'active')->where('batch_year', $currentBatchYear)->count()
            : 0;

        $verifiedCount = Alumnus::where('status', 'active')->where('is_verified', true)->count();
        $verifiedPct = $totalAlumni > 0 ? round(($verifiedCount / $totalAlumni) * 100) : 0;

        $ownContactCount = Alumnus::where('status', 'active')
            ->where(function ($q) {
                $q->whereNotNull('phone')->orWhereNotNull('email');
            })
            ->where('contact_is_parent', false)
            ->count();
        $ownContactPct = $totalAlumni > 0 ? round(($ownContactCount / $totalAlumni) * 100) : 0;

        // Batch distribution
        $batchCounts = Alumnus::where('status', 'active')
            ->whereNotNull('batch_year')
            ->select('batch_year', DB::raw('count(*) as count'))
            ->groupBy('batch_year')
            ->orderBy('batch_year', 'desc')
            ->get();

        $maxBatchCount = $batchCounts->max('count') ?: 1;

        // Recently added
        $recentlyAdded = Alumnus::where('status', 'active')->latest()->take(5)->get();

        // Data health
        $noContactCount = Alumnus::where('status', 'active')
            ->whereNull('phone')
            ->whereNull('email')
            ->count();

        $parentContactCount = Alumnus::where('status', 'active')
            ->where('contact_is_parent', true)
            ->count();

        $unverifiedCount = Alumnus::where('status', 'active')
            ->where('is_verified', false)
            ->count();

        return view('alumni.dashboard', compact(
            'school', 'settings', 'totalAlumni', 'totalBatches', 'currentBatchCount', 'currentBatchYear',
            'verifiedCount', 'verifiedPct', 'ownContactPct', 'batchCounts', 'maxBatchCount',
            'recentlyAdded', 'noContactCount', 'parentContactCount', 'unverifiedCount'
        ));
    }

    public function updateSettings(Request $request)
    {
        $settings = $this->getSettings();
        $settings->include_leavers = $request->boolean('include_leavers');
        $settings->save();

        return redirect()->back()->with('success', 'Alumni settings updated successfully.');
    }

    public function sync(Request $request)
    {
        $settings = $this->getSettings();
        $settings->last_synced_at = now();
        $settings->save();

        // Find students who have passed out or graduated
        $graduatedStudents = Student::where('status', 'passed_out')
            ->orWhere('status', 'graduated')
            ->get();

        $added = 0;
        foreach ($graduatedStudents as $std) {
            $exists = Alumnus::where('student_id', $std->id)->exists();
            if (!$exists) {
                $batchYear = 2026;
                if ($std->admission_date) {
                    $batchYear = (int)date('Y', strtotime($std->admission_date)) + 2;
                }
                Alumnus::create([
                    'school_id' => 1,
                    'student_id' => $std->id,
                    'full_name' => $std->first_name . ' ' . $std->last_name,
                    'gender' => $std->gender ?? 'Other',
                    'admission_no' => $std->admission_no,
                    'batch_year' => $batchYear,
                    'batch_label' => ($batchYear - 1) . '-' . $batchYear,
                    'last_class_name' => optional($std->schoolClass)->name ?? 'Class X',
                    'last_section_name' => optional($std->section)->name ?? 'A',
                    'date_of_birth' => $std->dob,
                    'phone' => $std->phone ?? optional($std->guardian)->phone,
                    'email' => $std->email ?? optional($std->guardian)->email,
                    'address' => $std->current_address,
                    'source' => 'graduated',
                    'contact_is_parent' => empty($std->phone),
                    'passed_out_at' => now(),
                ]);
                $added++;
            }
        }

        return redirect()->back()->with('success', "Sync completed. {$added} student(s) added to the alumni register.");
    }

    // ── DIRECTORY ──────────────────────────────────────────────────────────
    public function index(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'active');

        // Counts for tabs
        $activeCount = Alumnus::where('status', 'active')->count();
        $archivedCount = Alumnus::where('status', 'archived')->count();
        
        // Leavers: inactive or withdrawn students not yet on alumni
        $alumniStudentIds = Alumnus::whereNotNull('student_id')->pluck('student_id');
        $leaversQuery = Student::whereNotIn('id', $alumniStudentIds)
            ->whereIn('status', ['inactive', 'withdrawn', 'transferred', 'left']);
        $leaversCount = $leaversQuery->count();

        // Batches and Classes for dropdowns
        $availableBatches = Alumnus::whereNotNull('batch_year')->distinct()->orderBy('batch_year', 'desc')->pluck('batch_year');
        $availableClasses = Alumnus::whereNotNull('last_class_name')->distinct()->orderBy('last_class_name')->pluck('last_class_name');

        if ($tab === 'leavers') {
            $leavers = $leaversQuery->latest()->paginate(25);
            return view('alumni.index', compact('school', 'tab', 'activeCount', 'archivedCount', 'leaversCount', 'leavers'));
        }

        $query = Alumnus::where('status', $tab === 'archived' ? 'archived' : 'active');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                  ->orWhere('admission_no', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%")
                  ->orWhere('organisation', 'like', "%{$s}%")
                  ->orWhere('occupation', 'like', "%{$s}%");
            });
        }

        if ($request->filled('batch')) {
            $query->where('batch_year', $request->batch);
        }

        if ($request->filled('class')) {
            $query->where('last_class_name', $request->class);
        }

        if ($request->filled('source')) {
            $query->where('source', $request->source);
        }

        if ($request->filled('verified')) {
            $query->where('is_verified', $request->verified === 'yes');
        }

        $alumni = $query->orderBy('full_name')->paginate(25)->withQueryString();

        return view('alumni.index', compact(
            'school', 'tab', 'activeCount', 'archivedCount', 'leaversCount',
            'availableBatches', 'availableClasses', 'alumni'
        ));
    }

    public function create()
    {
        $school = School::first();
        return view('alumni.create', compact('school'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'gender' => 'nullable|string|max:20',
            'admission_no' => 'nullable|string|max:60',
            'batch_year' => 'nullable|integer|min:1900|max:2035',
            'batch_label' => 'nullable|string|max:60',
            'last_class_name' => 'nullable|string|max:100',
            'last_section_name' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:1000',
            'occupation' => 'nullable|string|max:150',
            'organisation' => 'nullable|string|max:150',
            'designation' => 'nullable|string|max:150',
            'industry' => 'nullable|string|max:100',
            'higher_education' => 'nullable|string|max:2000',
            'social_links' => 'nullable|array',
            'photo' => 'nullable|image|max:2048',
            'consent_contact' => 'nullable|boolean',
            'consent_directory' => 'nullable|boolean',
            'consent_showcase' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('alumni_photos', 'public');
        }

        $alumnus = Alumnus::create([
            'school_id' => 1,
            'full_name' => $validated['full_name'],
            'gender' => $validated['gender'] ?? null,
            'admission_no' => $validated['admission_no'] ?? null,
            'batch_year' => $validated['batch_year'] ?? null,
            'batch_label' => $validated['batch_label'] ?? null,
            'last_class_name' => $validated['last_class_name'] ?? null,
            'last_section_name' => $validated['last_section_name'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'country' => $validated['country'] ?? null,
            'address' => $validated['address'] ?? null,
            'occupation' => $validated['occupation'] ?? null,
            'organisation' => $validated['organisation'] ?? null,
            'designation' => $validated['designation'] ?? null,
            'industry' => $validated['industry'] ?? null,
            'higher_education' => $validated['higher_education'] ?? null,
            'social_links' => $request->input('social_links', []),
            'photo' => $photoPath,
            'consent_contact' => $request->boolean('consent_contact'),
            'consent_directory' => $request->boolean('consent_directory'),
            'consent_showcase' => $request->boolean('consent_showcase'),
            'notes' => $validated['notes'] ?? null,
            'source' => 'manual',
            'status' => 'active',
            'is_verified' => false,
            'contact_is_parent' => false,
        ]);

        return redirect()->route('alumni.show', $alumnus->id)->with('success', 'Alumnus added to register.');
    }

    public function show($id)
    {
        $school = School::first();
        $alumnus = Alumnus::with('student')->findOrFail($id);
        return view('alumni.show', compact('school', 'alumnus'));
    }

    public function edit($id)
    {
        $school = School::first();
        $alumnus = Alumnus::findOrFail($id);
        return view('alumni.edit', compact('school', 'alumnus'));
    }

    public function update(Request $request, $id)
    {
        $alumnus = Alumnus::findOrFail($id);

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'gender' => 'nullable|string|max:20',
            'admission_no' => 'nullable|string|max:60',
            'batch_year' => 'nullable|integer|min:1900|max:2035',
            'batch_label' => 'nullable|string|max:60',
            'last_class_name' => 'nullable|string|max:100',
            'last_section_name' => 'nullable|string|max:100',
            'date_of_birth' => 'nullable|date',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:1000',
            'occupation' => 'nullable|string|max:150',
            'organisation' => 'nullable|string|max:150',
            'designation' => 'nullable|string|max:150',
            'industry' => 'nullable|string|max:100',
            'higher_education' => 'nullable|string|max:2000',
            'social_links' => 'nullable|array',
            'photo' => 'nullable|image|max:2048',
            'consent_contact' => 'nullable|boolean',
            'consent_directory' => 'nullable|boolean',
            'consent_showcase' => 'nullable|boolean',
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($request->hasFile('photo')) {
            $alumnus->photo = $request->file('photo')->store('alumni_photos', 'public');
        }

        $alumnus->full_name = $validated['full_name'];
        $alumnus->gender = $validated['gender'] ?? $alumnus->gender;
        if ($alumnus->student_id === null) {
            $alumnus->admission_no = $validated['admission_no'] ?? $alumnus->admission_no;
            $alumnus->batch_year = $validated['batch_year'] ?? $alumnus->batch_year;
            $alumnus->batch_label = $validated['batch_label'] ?? $alumnus->batch_label;
            $alumnus->last_class_name = $validated['last_class_name'] ?? $alumnus->last_class_name;
            $alumnus->last_section_name = $validated['last_section_name'] ?? $alumnus->last_section_name;
        }
        $alumnus->date_of_birth = $validated['date_of_birth'] ?? $alumnus->date_of_birth;
        $alumnus->phone = $validated['phone'] ?? null;
        $alumnus->email = $validated['email'] ?? null;
        $alumnus->city = $validated['city'] ?? null;
        $alumnus->state = $validated['state'] ?? null;
        $alumnus->country = $validated['country'] ?? null;
        $alumnus->address = $validated['address'] ?? null;
        $alumnus->occupation = $validated['occupation'] ?? null;
        $alumnus->organisation = $validated['organisation'] ?? null;
        $alumnus->designation = $validated['designation'] ?? null;
        $alumnus->industry = $validated['industry'] ?? null;
        $alumnus->higher_education = $validated['higher_education'] ?? null;
        $alumnus->social_links = $request->input('social_links', []);
        $alumnus->consent_contact = $request->boolean('consent_contact');
        $alumnus->consent_directory = $request->boolean('consent_directory');
        $alumnus->consent_showcase = $request->boolean('consent_showcase');
        $alumnus->notes = $validated['notes'] ?? null;
        $alumnus->contact_is_parent = false; // user has manually edited their contact
        $alumnus->save();

        return redirect()->route('alumni.show', $alumnus->id)->with('success', 'Profile updated successfully.');
    }

    public function verify(Request $request, $id)
    {
        $alumnus = Alumnus::findOrFail($id);
        $alumnus->is_verified = $request->boolean('verified', true);
        $alumnus->save();

        return redirect()->back()->with('success', $alumnus->is_verified ? 'Alumnus marked as verified.' : 'Verification removed.');
    }

    public function archive(Request $request, $id)
    {
        $alumnus = Alumnus::findOrFail($id);
        $alumnus->status = 'archived';
        $alumnus->save();

        return redirect()->route('alumni.index')->with('success', "{$alumnus->full_name} moved to archived.");
    }

    public function restore(Request $request, $id)
    {
        $alumnus = Alumnus::findOrFail($id);
        $alumnus->status = 'active';
        $alumnus->save();

        return redirect()->route('alumni.show', $alumnus->id)->with('success', "{$alumnus->full_name} restored to active register.");
    }

    public function destroy($id)
    {
        $alumnus = Alumnus::findOrFail($id);
        $alumnus->delete();

        return redirect()->route('alumni.index')->with('success', 'Alumnus removed permanently.');
    }

    public function addLeaver(Request $request, $studentId)
    {
        $student = Student::findOrFail($studentId);

        $exists = Alumnus::where('student_id', $student->id)->first();
        if ($exists) {
            $exists->status = 'active';
            $exists->save();
            return redirect()->route('alumni.show', $exists->id)->with('info', 'Student is already on register.');
        }

        $batchYear = (int)date('Y');
        if ($student->admission_date) {
            $batchYear = (int)date('Y', strtotime($student->admission_date)) + 1;
        }

        $alumnus = Alumnus::create([
            'school_id' => 1,
            'student_id' => $student->id,
            'full_name' => $student->first_name . ' ' . $student->last_name,
            'gender' => $student->gender ?? 'Other',
            'admission_no' => $student->admission_no,
            'batch_year' => $batchYear,
            'batch_label' => ($batchYear - 1) . '-' . $batchYear,
            'last_class_name' => optional($student->schoolClass)->name ?? 'Nursery',
            'last_section_name' => optional($student->section)->name ?? 'A',
            'date_of_birth' => $student->dob,
            'phone' => $student->phone ?? optional($student->guardian)->phone,
            'email' => $student->email ?? optional($student->guardian)->email,
            'address' => $student->current_address,
            'source' => 'left',
            'status' => 'active',
            'contact_is_parent' => empty($student->phone),
            'left_at' => now(),
        ]);

        return redirect()->route('alumni.show', $alumnus->id)->with('success', "{$alumnus->full_name} added to alumni register.");
    }

    public function export(Request $request)
    {
        $query = Alumnus::where('status', 'active');

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('full_name', 'like', "%{$s}%")
                  ->orWhere('admission_no', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }
        if ($request->filled('batch')) {
            $query->where('batch_year', $request->batch);
        }
        if ($request->filled('class')) {
            $query->where('last_class_name', $request->class);
        }

        $alumni = $query->orderBy('full_name')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="alumni_directory_' . date('Y-m-d') . '.csv"',
        ];

        $callback = function () use ($alumni) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['ID', 'Full Name', 'Admission No', 'Batch Year', 'Last Class', 'Phone', 'Email', 'City', 'Organisation', 'Occupation', 'Status', 'Verified']);
            foreach ($alumni as $a) {
                fputcsv($f, [
                    $a->id,
                    $a->full_name,
                    $a->admission_no,
                    $a->batch_year,
                    $a->last_class_name . ($a->last_section_name ? ' · ' . $a->last_section_name : ''),
                    $a->phone,
                    $a->email,
                    $a->city,
                    $a->organisation,
                    $a->occupation,
                    $a->status,
                    $a->is_verified ? 'Yes' : 'No'
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    // ── EVENTS ─────────────────────────────────────────────────────────────
    public function events(Request $request)
    {
        $school = School::first();
        $tab = $request->query('tab', 'upcoming');

        $upcomingCount = AlumniEvent::where('status', 'published')->where('starts_at', '>=', now()->startOfDay())->count();
        $draftsCount = AlumniEvent::where('status', 'draft')->count();
        $pastCount = AlumniEvent::where(function($q) {
            $q->where('status', 'completed')
              ->orWhere(function($sq) {
                  $sq->where('status', 'published')->where('starts_at', '<', now()->startOfDay());
              });
        })->count();
        $cancelledCount = AlumniEvent::where('status', 'cancelled')->count();

        $query = AlumniEvent::query();

        if ($tab === 'drafts') {
            $query->where('status', 'draft');
        } elseif ($tab === 'past') {
            $query->where(function($q) {
                $q->where('status', 'completed')
                  ->orWhere(function($sq) {
                      $sq->where('status', 'published')->where('starts_at', '<', now()->startOfDay());
                  });
            });
        } elseif ($tab === 'cancelled') {
            $query->where('status', 'cancelled');
        } else {
            // upcoming
            $query->where('status', 'published')->where('starts_at', '>=', now()->startOfDay());
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where('title', 'like', "%{$s}%")->orWhere('venue', 'like', "%{$s}%");
        }

        $events = $query->orderBy('starts_at', $tab === 'past' ? 'desc' : 'asc')->paginate(20)->withQueryString();

        return view('alumni.events', compact(
            'school', 'tab', 'upcomingCount', 'draftsCount', 'pastCount', 'cancelledCount', 'events'
        ));
    }

    public function createEvent()
    {
        $school = School::first();
        $availableBatches = Alumnus::whereNotNull('batch_year')->distinct()->orderBy('batch_year', 'desc')->pluck('batch_year');
        return view('alumni.events_create', compact('school', 'availableBatches'));
    }

    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'type' => 'required|string|max:50',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:500',
            'online_url' => 'nullable|url|max:500',
            'description' => 'nullable|string|max:5000',
            'audience_batches' => 'nullable|string|max:300',
            'capacity' => 'nullable|integer|min:1',
            'rsvp_deadline' => 'nullable|date',
            'max_guests' => 'nullable|integer|min:0|max:10',
            'allow_guests' => 'nullable|boolean',
            'contribution_note' => 'nullable|string|max:255',
            'cover_image' => 'nullable|image|max:4096',
            'show_on_website' => 'nullable|boolean',
        ]);

        $coverPath = null;
        if ($request->hasFile('cover_image')) {
            $coverPath = $request->file('cover_image')->store('alumni_events', 'public');
        }

        $event = AlumniEvent::create([
            'school_id' => 1,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'venue' => $validated['venue'] ?? null,
            'map_url' => $validated['map_url'] ?? null,
            'online_url' => $validated['online_url'] ?? null,
            'description' => $validated['description'] ?? null,
            'audience_batches' => $validated['audience_batches'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'rsvp_deadline' => $validated['rsvp_deadline'] ?? null,
            'max_guests' => $validated['max_guests'] ?? 2,
            'allow_guests' => $request->boolean('allow_guests', true),
            'contribution_note' => $validated['contribution_note'] ?? null,
            'cover_image' => $coverPath,
            'show_on_website' => $request->boolean('show_on_website', true),
            'status' => 'draft',
            'public_token' => Str::random(32),
        ]);

        return redirect()->route('alumni.events.show', $event->id)->with('success', 'Event draft saved.');
    }

    public function showEvent(Request $request, $id)
    {
        $school = School::first();
        $event = AlumniEvent::with('rsvps')->findOrFail($id);
        $tab = $request->query('tab', 'overview');

        // Stats
        $goingCount = $event->going_count;
        $headcount = $event->headcount;
        $maybeCount = $event->maybe_count;
        $declinedCount = $event->declined_count;
        $waitlistedCount = $event->waitlisted_count;
        $placesLeft = $event->capacity ? max(0, $event->capacity - $headcount) : 'Unlimited';

        // Batch breakdown
        $batchBreakdown = $event->rsvps()
            ->whereIn('response', ['going', 'walk_in'])
            ->whereNotNull('batch_year')
            ->select('batch_year', DB::raw('sum(1 + coalesce(guests, 0)) as people'))
            ->groupBy('batch_year')
            ->orderBy('batch_year', 'desc')
            ->get();

        // RSVPs list for responses tab
        $rsvpsQuery = $event->rsvps();

        if ($request->filled('response')) {
            $respFilter = $request->response;
            if ($respFilter === 'arrived') {
                $rsvpsQuery->whereNotNull('checked_in_at');
            } elseif ($respFilter === 'not_arrived') {
                $rsvpsQuery->whereIn('response', ['going', 'walk_in'])->whereNull('checked_in_at');
            } elseif ($respFilter === 'invited') {
                $rsvpsQuery->where('response', 'invited');
            } else {
                $rsvpsQuery->where('response', $respFilter);
            }
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $rsvpsQuery->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('email', 'like', "%{$s}%");
            });
        }

        $rsvps = $rsvpsQuery->latest()->paginate(25)->withQueryString();

        return view('alumni.events_show', compact(
            'school', 'event', 'tab', 'goingCount', 'headcount', 'maybeCount',
            'declinedCount', 'waitlistedCount', 'placesLeft', 'batchBreakdown', 'rsvps'
        ));
    }

    public function editEvent($id)
    {
        $school = School::first();
        $event = AlumniEvent::findOrFail($id);
        $availableBatches = Alumnus::whereNotNull('batch_year')->distinct()->orderBy('batch_year', 'desc')->pluck('batch_year');
        return view('alumni.events_edit', compact('school', 'event', 'availableBatches'));
    }

    public function updateEvent(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'type' => 'required|string|max:50',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue' => 'nullable|string|max:255',
            'map_url' => 'nullable|url|max:500',
            'online_url' => 'nullable|url|max:500',
            'description' => 'nullable|string|max:5000',
            'audience_batches' => 'nullable|string|max:300',
            'capacity' => 'nullable|integer|min:1',
            'rsvp_deadline' => 'nullable|date',
            'max_guests' => 'nullable|integer|min:0|max:10',
            'allow_guests' => 'nullable|boolean',
            'contribution_note' => 'nullable|string|max:255',
            'cover_image' => 'nullable|image|max:4096',
            'show_on_website' => 'nullable|boolean',
        ]);

        if ($request->hasFile('cover_image')) {
            $event->cover_image = $request->file('cover_image')->store('alumni_events', 'public');
        }

        $event->update([
            'title' => $validated['title'],
            'type' => $validated['type'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'venue' => $validated['venue'] ?? null,
            'map_url' => $validated['map_url'] ?? null,
            'online_url' => $validated['online_url'] ?? null,
            'description' => $validated['description'] ?? null,
            'audience_batches' => $validated['audience_batches'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'rsvp_deadline' => $validated['rsvp_deadline'] ?? null,
            'max_guests' => $validated['max_guests'] ?? 2,
            'allow_guests' => $request->boolean('allow_guests', true),
            'contribution_note' => $validated['contribution_note'] ?? null,
            'show_on_website' => $request->boolean('show_on_website', true),
        ]);

        return redirect()->route('alumni.events.show', $event->id)->with('success', 'Event updated successfully.');
    }

    public function publishEvent(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $event->status = 'published';
        $event->save();

        return redirect()->route('alumni.events.show', $event->id)->with('success', 'Event published! Share link is now active.');
    }

    public function completeEvent(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $event->status = 'completed';
        $event->save();

        return redirect()->route('alumni.events.show', $event->id)->with('success', 'Event marked as completed.');
    }

    public function cancelEvent(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $event->status = 'cancelled';
        $event->save();

        return redirect()->route('alumni.events.show', $event->id)->with('success', 'Event has been cancelled.');
    }

    public function destroyEvent($id)
    {
        $event = AlumniEvent::findOrFail($id);
        $event->rsvps()->delete();
        $event->delete();

        return redirect()->route('alumni.events')->with('success', 'Event deleted.');
    }

    public function storeRsvp(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'batch_year' => 'nullable|integer|min:1900|max:2035',
            'response' => 'required|in:going,maybe,declined',
            'guests' => 'nullable|integer|min:0|max:10',
            'note' => 'nullable|string|max:500',
        ]);

        $alumnus = null;
        if (!empty($validated['phone'])) {
            $alumnus = Alumnus::where('phone', $validated['phone'])->first();
        }

        $passCode = 'AEV-' . strtoupper(Str::random(6));

        AlumniEventRsvp::create([
            'alumni_event_id' => $event->id,
            'alumnus_id' => optional($alumnus)->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'batch_year' => $validated['batch_year'] ?? optional($alumnus)->batch_year,
            'response' => $validated['response'],
            'guests' => $validated['guests'] ?? 0,
            'note' => $validated['note'] ?? null,
            'pass_code' => $passCode,
            'source' => 'staff',
        ]);

        return redirect()->route('alumni.events.show', ['id' => $event->id, 'tab' => 'responses'])->with('success', 'Response recorded.');
    }

    public function exportEvent(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $rsvps = $event->rsvps()->latest()->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="event_' . Str::slug($event->title) . '_responses.csv"',
        ];

        $callback = function () use ($event, $rsvps) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Name', 'Phone', 'Email', 'Batch', 'Response', 'Guests', 'Pass Code', 'Checked In At', 'Source', 'Note']);
            foreach ($rsvps as $r) {
                fputcsv($f, [
                    $r->name,
                    $r->phone,
                    $r->email,
                    $r->batch_year,
                    $r->response_text,
                    $r->guests,
                    $r->pass_code,
                    $r->checked_in_at ? $r->checked_in_at->format('d M Y, h:i A') : 'No',
                    $r->source,
                    $r->note
                ]);
            }
            fclose($f);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function posterEvent($id)
    {
        $school = School::first();
        $event = AlumniEvent::findOrFail($id);
        $publicUrl = route('alumni.public_event', $event->public_token);
        return view('alumni.events_poster', compact('school', 'event', 'publicUrl'));
    }

    // ── CHECK-IN & DESK ────────────────────────────────────────────────────
    public function checkin(Request $request)
    {
        $school = School::first();

        // Published events today onwards or recent
        $events = AlumniEvent::where('status', 'published')
            ->where('starts_at', '>=', now()->subDays(1))
            ->orderBy('starts_at', 'asc')
            ->get();

        return view('alumni.checkin', compact('school', 'events'));
    }

    public function desk($id)
    {
        $event = AlumniEvent::findOrFail($id);
        return view('alumni.event_desk', compact('event'));
    }

    private function getDeskCounts(AlumniEvent $event)
    {
        $arrived = $event->rsvps()->whereNotNull('checked_in_at')->count();
        $arrivedHeadcount = $event->rsvps()->whereNotNull('checked_in_at')->get()->sum(function($r) {
            return 1 + (int)$r->guests;
        });
        $expectedHeadcount = $event->headcount;

        return [
            'arrived' => $arrived,
            'arrived_headcount' => $arrivedHeadcount,
            'expected_headcount' => $expectedHeadcount,
        ];
    }

    public function deskSearch(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $q = trim($request->query('q', ''));

        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $rsvps = $event->rsvps()
            ->where(function($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                      ->orWhere('phone', 'like', "%{$q}%")
                      ->orWhere('pass_code', 'like', "%{$q}%");
            })
            ->take(15)
            ->get()
            ->map(function($r) {
                return [
                    'id' => $r->id,
                    'name' => $r->name,
                    'phone' => $r->phone,
                    'batch_year' => $r->batch_year,
                    'pass_code' => $r->pass_code,
                    'response' => $r->response,
                    'response_text' => $r->response_text,
                    'guests' => $r->guests,
                    'checked_in_at' => $r->checked_in_at ? $r->checked_in_at->format('h:i A') : null,
                ];
            });

        return response()->json(['results' => $rsvps]);
    }

    public function deskCheckin(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);

        $rsvp = null;
        if ($request->filled('rsvp_id')) {
            $rsvp = $event->rsvps()->find($request->rsvp_id);
        } elseif ($request->filled('code')) {
            $code = trim($request->code);
            $rsvp = $event->rsvps()->where('pass_code', $code)->first();
            if (!$rsvp && !str_starts_with($code, 'AEV-')) {
                $rsvp = $event->rsvps()->where('pass_code', 'AEV-' . strtoupper($code))->first();
            }
        }

        if (!$rsvp) {
            return response()->json([
                'status' => 'not_found',
                'message' => 'No registration found with this pass code.',
                'counts' => $this->getDeskCounts($event),
            ]);
        }

        if ($rsvp->checked_in_at) {
            return response()->json([
                'status' => 'already',
                'message' => "{$rsvp->name} already checked in at " . $rsvp->checked_in_at->format('h:i A'),
                'rsvp' => [
                    'id' => $rsvp->id,
                    'name' => $rsvp->name,
                    'guests' => $rsvp->guests,
                    'checked_in_at' => $rsvp->checked_in_at->format('h:i A'),
                ],
                'counts' => $this->getDeskCounts($event),
            ]);
        }

        if ($request->has('guests') && $request->guests !== null) {
            $rsvp->guests = max(0, (int)$request->guests);
        }

        $rsvp->checked_in_at = now();
        $rsvp->save();

        return response()->json([
            'status' => 'checked_in',
            'message' => "Welcome, {$rsvp->name}! Checked in.",
            'rsvp' => [
                'id' => $rsvp->id,
                'name' => $rsvp->name,
                'guests' => $rsvp->guests,
                'checked_in_at' => $rsvp->checked_in_at->format('h:i A'),
            ],
            'counts' => $this->getDeskCounts($event),
        ]);
    }

    public function deskUndo(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);
        $rsvp = $event->rsvps()->findOrFail($request->rsvp_id);
        $rsvp->checked_in_at = null;
        $rsvp->save();

        return response()->json([
            'status' => 'undone',
            'message' => "Check-in undone for {$rsvp->name}.",
            'counts' => $this->getDeskCounts($event),
        ]);
    }

    public function deskWalkin(Request $request, $id)
    {
        $event = AlumniEvent::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'batch_year' => 'nullable|integer|min:1900|max:2035',
            'guests' => 'nullable|integer|min:0|max:20',
        ]);

        $passCode = 'AEV-' . strtoupper(Str::random(6));

        $rsvp = AlumniEventRsvp::create([
            'alumni_event_id' => $event->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'batch_year' => $validated['batch_year'] ?? null,
            'response' => 'walk_in',
            'guests' => $validated['guests'] ?? 0,
            'pass_code' => $passCode,
            'checked_in_at' => now(),
            'source' => 'walk_in',
        ]);

        return response()->json([
            'status' => 'checked_in',
            'message' => "Walk-in added: {$rsvp->name} checked in.",
            'rsvp' => [
                'id' => $rsvp->id,
                'name' => $rsvp->name,
                'guests' => $rsvp->guests,
                'checked_in_at' => $rsvp->checked_in_at->format('h:i A'),
            ],
            'counts' => $this->getDeskCounts($event),
        ]);
    }

    // ── GUIDE ──────────────────────────────────────────────────────────────
    public function guide()
    {
        $school = School::first();
        return view('alumni.guide', compact('school'));
    }

    // ── PUBLIC RSVP PAGE ───────────────────────────────────────────────────
    public function publicEvent($token)
    {
        $event = AlumniEvent::where('public_token', $token)->firstOrFail();
        $school = School::first();
        return view('alumni.public_rsvp', compact('event', 'school'));
    }

    public function storePublicRsvp(Request $request, $token)
    {
        $event = AlumniEvent::where('public_token', $token)->firstOrFail();

        // Honeypot anti-spam check
        if ($request->filled('website')) {
            return redirect()->back();
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'batch_year' => 'nullable|integer|min:1900|max:2035',
            'response' => 'required|in:going,maybe,declined',
            'guests' => 'nullable|integer|min:0|max:10',
            'note' => 'nullable|string|max:500',
        ]);

        // Check if event is waitlisted
        $response = $validated['response'];
        if ($response === 'going' && $event->capacity && $event->headcount >= $event->capacity) {
            $response = 'waitlisted';
        }

        $passCode = 'AEV-' . strtoupper(Str::random(6));

        $rsvp = AlumniEventRsvp::create([
            'alumni_event_id' => $event->id,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'batch_year' => $validated['batch_year'] ?? null,
            'response' => $response,
            'guests' => $validated['guests'] ?? 0,
            'note' => $validated['note'] ?? null,
            'pass_code' => $passCode,
            'source' => 'public',
        ]);

        return redirect()->back()->with([
            'rsvp_success' => true,
            'pass_code' => $passCode,
            'guest_name' => $rsvp->name,
            'response_type' => $rsvp->response,
        ]);
    }
}
