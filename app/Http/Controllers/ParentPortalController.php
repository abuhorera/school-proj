<?php

namespace App\Http\Controllers;

use App\Models\CanteenTopup;
use App\Models\CanteenTransaction;
use App\Models\CanteenWallet;
use App\Models\FeeConcessionRequest;
use App\Models\FeeDiscount;
use App\Models\GatePass;
use App\Models\PtmAttendance;
use App\Models\PtmMeeting;
use App\Models\School;
use App\Models\StudentBehavior;
use App\Models\StudentFeeAllocation;
use App\Models\TeacherDailyReport;
use App\Models\TransportBoardingLog;
use App\Models\TransportStudentAssignment;
use App\Services\Portal\StudentPortalContext;
use App\Services\Privacy\PrivacyConsentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Handles Parent/Guardian-specific self-service features inside the portal:
 * Transport & Boarding Logs, Digital Gate Pass Requests, DPDP Parental Consents,
 * Fee Concession Requests, Canteen Wallet Top-up Orders, PTM RSVP, and Teacher Daily Reports.
 */
class ParentPortalController extends Controller
{
    public function __construct(private StudentPortalContext $context)
    {
    }

    private function bootstrap(Request $request, bool $parentWriteOnly = false): array
    {
        $user = $request->user();
        $this->context->authorizePortalRole($user);

        if ($parentWriteOnly && $user->isStudent()) {
            abort(403, 'This action requires a Parent / Guardian account.');
        }

        if ($user->isStudent() && !$parentWriteOnly) {
            abort(403, 'This section is available on Parent / Guardian accounts.');
        }

        $school = School::find($user->school_id ?? null) ?? School::first();
        $schoolId = (int) ($school?->id ?? 1);
        $students = $this->context->resolveAuthorizedStudents($request, $user);
        $selectedStudent = $this->context->resolveSelectedStudent($request, $user, $students);

        return compact('user', 'school', 'schoolId', 'students', 'selectedStudent');
    }

    public function transport(Request $request)
    {
        $this->context->ensureModuleEnabled('campus');
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];

        $assignment = null;
        $stops = collect();
        $schedules = collect();
        $boardingLogs = collect();

        if ($selectedStudent) {
            $assignment = TransportStudentAssignment::with(['route.vehicle.driver', 'route.stops', 'route.schedules', 'stop'])
                ->where('student_id', $selectedStudent->id)
                ->where('status', 'Active')
                ->latest('id')
                ->first();

            if ($assignment?->route) {
                $stops = $assignment->route->stops;
                $schedules = $assignment->route->schedules;
            }

            $boardingLogs = TransportBoardingLog::with(['route', 'vehicle', 'stop'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->take(30)
                ->get();
        }

        return view('portal.parent_transport', array_merge($ctx, compact(
            'assignment',
            'stops',
            'schedules',
            'boardingLogs'
        )));
    }

    public function gatePasses(Request $request)
    {
        $this->context->ensureModuleEnabled('campus');
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];

        $gatePasses = collect();
        if ($selectedStudent) {
            $gatePasses = GatePass::where('school_id', $ctx['schoolId'])
                ->where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->take(20)
                ->get();
        }

        return view('portal.parent_gate_passes', array_merge($ctx, compact('gatePasses')));
    }

    public function storeGatePass(Request $request)
    {
        $this->context->ensureModuleEnabled('campus');
        $ctx = $this->bootstrap($request, true);
        $user = $ctx['user'];

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'escort_name' => 'required|string|min:2|max:150',
            'escort_relation' => 'required|string|in:Father,Mother,Guardian,Grandparent,Sibling,Authorized Escort',
            'escort_phone' => 'required|string|min:7|max:30',
            'escort_id_proof' => 'nullable|string|max:100',
            'purpose' => 'required|string|in:Early Pickup,Medical Appointment,Family Emergency,Authorized Visitor,Other',
            'reason_text' => 'required|string|min:5|max:500',
            'pickup_time' => 'nullable|date',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $passNo = 'GP-REQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        GatePass::create([
            'school_id' => $student->school_id ?? $ctx['schoolId'],
            'pass_number' => $passNo,
            'student_id' => $student->id,
            'visitor_name' => $student->full_name,
            'phone' => trim($validated['escort_phone']),
            'purpose' => $validated['purpose'],
            'reason_text' => trim($validated['reason_text']),
            'escort_name' => trim($validated['escort_name']),
            'escort_relation' => $validated['escort_relation'],
            'escort_phone' => trim($validated['escort_phone']),
            'escort_id_proof' => trim((string) ($validated['escort_id_proof'] ?? '')) ?: 'Parent Portal Verified',
            'gate_name' => 'Main Gate',
            'is_return_expected' => false,
            'status' => 'requested',
            'notes' => 'Requested via Parent Panel by ' . $user->name,
            'in_time' => !empty($validated['pickup_time']) ? \Carbon\Carbon::parse($validated['pickup_time']) : now(),
        ]);

        return redirect()->route('portal.parent.gate-passes', ['student_id' => $student->id])
            ->with('success', "Gate pass request {$passNo} submitted to Front Office for approval.");
    }

    public function consents(Request $request)
    {
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];

        $catalog = PrivacyConsentService::PURPOSES;
        $consents = collect();

        if ($selectedStudent) {
            $consents = $selectedStudent->privacyConsents()->get()->keyBy('purpose_code');
        }

        return view('portal.parent_consents', array_merge($ctx, compact('catalog', 'consents')));
    }

    public function updateConsent(Request $request, PrivacyConsentService $consentService)
    {
        $ctx = $this->bootstrap($request, true);
        $validated = $request->validate([
            'student_id' => 'required|integer',
            'purpose_code' => 'required|string',
            'status' => 'required|in:granted,withdrawn,declined',
            'notes' => 'nullable|string|max:500',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $consentService->updateConsent(
            $student,
            $validated['purpose_code'],
            $validated['status'],
            $student->guardian?->id,
            $validated['notes'] ?? null,
            'parent_portal_authenticated',
            $request->ip()
        );

        return redirect()->route('portal.parent.consents', ['student_id' => $student->id])
            ->with('success', 'Your parental consent preference has been recorded.');
    }

    public function storeConcessionRequest(Request $request)
    {
        $this->context->ensureModuleEnabled('fees');
        $ctx = $this->bootstrap($request, true);
        $user = $ctx['user'];

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'fee_discount_id' => 'required|integer|exists:fee_discounts,id',
            'reason' => 'required|string|min:5|max:500',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $discount = FeeDiscount::where('is_active', true)->findOrFail($validated['fee_discount_id']);

        $allocations = StudentFeeAllocation::where('student_id', $student->id)
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)
            ->get()
            ->filter(fn ($a) => $a->balance > 0);

        if ($allocations->isEmpty()) {
            return back()->withErrors(['concession' => 'No unpaid fee heads found to request a concession on.']);
        }

        $duplicate = FeeConcessionRequest::where('student_id', $student->id)
            ->where('fee_discount_id', $discount->id)
            ->where('status', FeeConcessionRequest::PENDING)
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['concession' => "A pending concession request for {$discount->name} already exists."]);
        }

        $totalBalance = round((float) $allocations->sum(fn ($a) => $a->balance), 2);
        $estimatedAmount = $discount->type === 'percentage'
            ? round($totalBalance * ((float) $discount->amount / 100), 2)
            : min($totalBalance, round((float) $discount->amount, 2));

        FeeConcessionRequest::create([
            'student_id' => $student->id,
            'fee_discount_id' => $discount->id,
            'allocation_ids' => $allocations->pluck('id')->values()->all(),
            'amount' => $estimatedAmount,
            'reason' => '[Parent Request] ' . trim($validated['reason']),
            'status' => FeeConcessionRequest::PENDING,
            'requested_by' => $user->id,
        ]);

        return redirect()->route('portal.fees', ['student_id' => $student->id])
            ->with('success', 'Fee concession request submitted for School Admin / Accountant approval.');
    }

    public function requestCanteenTopup(Request $request)
    {
        $this->context->ensureModuleEnabled('canteen');
        $ctx = $this->bootstrap($request, true);
        $user = $ctx['user'];

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'amount' => 'required|numeric|min:50|max:10000',
            'method' => 'required|in:upi,online,card,bank_transfer',
            'notes' => 'nullable|string|max:255',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $wallet = CanteenWallet::where('holder_type', 'student')
            ->where('holder_id', $student->id)
            ->firstOrFail();

        $topupNo = 'TOP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));

        CanteenTopup::create([
            'topup_no' => $topupNo,
            'wallet_id' => $wallet->id,
            'amount' => round((float) $validated['amount'], 2),
            'method' => $validated['method'],
            'status' => 'pending',
            'notes' => trim(($validated['notes'] ?? '') !== '' ? $validated['notes'] : ('Requested via Parent Panel by ' . $user->name)),
        ]);

        return redirect()->route('portal.campus', ['student_id' => $student->id])
            ->with('success', "Canteen recharge order {$topupNo} (₹" . number_format((float) $validated['amount'], 2) . ") created and is pending confirmation.");
    }

    public function rsvpPtm(Request $request, int $id)
    {
        $this->context->ensureModuleEnabled('engagement');
        $ctx = $this->bootstrap($request, true);

        $validated = $request->validate([
            'student_id' => 'required|integer',
            'attendance_status' => 'required|in:Confirmed,Reschedule Requested,Unable to Attend',
            'slot_time' => 'nullable|string|max:50',
        ]);

        $student = $this->context->resolveStudentForUser($request, (int) $validated['student_id']);
        $meeting = PtmMeeting::where('school_id', $ctx['schoolId'])->findOrFail($id);

        PtmAttendance::updateOrCreate(
            [
                'ptm_meeting_id' => $meeting->id,
                'student_id' => $student->id,
            ],
            [
                'school_id' => $student->school_id ?? $ctx['schoolId'],
                'guardian_id' => $student->guardian?->id,
                'slot_time' => trim((string) ($validated['slot_time'] ?? '')) ?: ($meeting->start_time . ' – ' . $meeting->end_time),
                'attendance_status' => $validated['attendance_status'],
                'visible_to_parent' => true,
            ]
        );

        return redirect()->route('portal.engagement', ['student_id' => $student->id])
            ->with('success', 'Your PTM attendance RSVP has been saved.');
    }

    public function dailyReports(Request $request)
    {
        $this->context->ensureModuleEnabled('academics');
        $ctx = $this->bootstrap($request);
        $selectedStudent = $ctx['selectedStudent'];
        $academic = $selectedStudent ? $this->context->classAndSectionFor($selectedStudent) : [];

        $reports = collect();
        $behaviors = collect();

        if ($selectedStudent) {
            $reports = TeacherDailyReport::with(['staff', 'entries.schoolClass', 'entries.section', 'entries.subject'])
                ->where('school_id', $ctx['schoolId'])
                ->where('status', TeacherDailyReport::STATUS_APPROVED)
                ->when(!empty($academic['class_id']), function ($q) use ($academic) {
                    $q->whereHas('entries', function ($eq) use ($academic) {
                        $eq->where('class_id', $academic['class_id']);
                        if (!empty($academic['section_id'])) {
                            $eq->where(fn ($sq) => $sq->where('section_id', $academic['section_id'])->orWhereNull('section_id'));
                        }
                    });
                })
                ->orderByDesc('report_date')
                ->take(15)
                ->get();

            $behaviors = StudentBehavior::where('student_id', $selectedStudent->id)
                ->orderByDesc('id')
                ->take(15)
                ->get();
        }

        return view('portal.parent_daily_reports', array_merge($ctx, compact(
            'academic',
            'reports',
            'behaviors'
        )));
    }
}
