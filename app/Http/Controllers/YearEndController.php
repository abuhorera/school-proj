<?php

namespace App\Http\Controllers;

use App\Models\AcademicSession;
use App\Models\School;
use App\Services\Fees\CarryForwardService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Year-end for fees: carry unpaid fees into the next session, close a session for fees.
 * GET = fees.view, POST = fees.configure; unlocking needs fees.concession.approve (config/permissions.php).
 */
class YearEndController extends Controller
{
    public function index(Request $request, CarryForwardService $carry)
    {
        $sessions = AcademicSession::orderByDesc('start_date')->orderByDesc('id')->get();

        $from = $request->filled('from_session_id') ? $sessions->firstWhere('id', (int) $request->from_session_id) : null;
        $to = $request->filled('to_session_id') ? $sessions->firstWhere('id', (int) $request->to_session_id) : null;
        $includeLeft = $request->boolean('include_left');

        $plan = null;
        $planError = null;
        if ($from && $to) {
            if ($from->id === $to->id) {
                $planError = 'Choose two different sessions.';
            } else {
                $plan = $carry->plan($from, $to, $includeLeft);
            }
        }

        $history = DB::table('fee_carry_forwards')
            ->selectRaw('from_session_id, to_session_id, COUNT(*) as students, SUM(amount) as amount, MAX(created_at) as last_run')
            ->groupBy('from_session_id', 'to_session_id')->orderByDesc('last_run')->get();

        return view('fees.carry_forward', [
            'school' => School::first(), 'sessions' => $sessions, 'from' => $from, 'to' => $to, 'plan' => $plan, 'planError' => $planError,
            'includeLeft' => $includeLeft, 'history' => $history, 'sessionNames' => $sessions->pluck('name', 'id'),
            'suggestedDue' => $to?->start_date ? Carbon::parse($to->start_date)->addDays(30)->toDateString() : now()->addDays(30)->toDateString(),
        ]);
    }

    public function run(Request $request, CarryForwardService $carry)
    {
        $data = $request->validate([
            'from_session_id' => 'required|integer|exists:academic_sessions,id',
            'to_session_id' => 'required|integer|exists:academic_sessions,id|different:from_session_id',
            'due_date' => 'required|date',
        ]);

        $result = $carry->run(
            AcademicSession::findOrFail($data['from_session_id']), AcademicSession::findOrFail($data['to_session_id']),
            Carbon::parse($data['due_date']), $request->boolean('include_left'), $request->boolean('lock_from'), $request->user()->id
        );

        $left = $result['leavers_skipped'] ? " {$result['leavers_skipped']} student(s) who left were not carried: write their dues off, or run again with them included." : '';

        return redirect()->route('fees.carry-forward')->with('success', sprintf('₹%s from %d student(s) moved to Arrears in the next session.%s', number_format($result['amount'], 2), $result['students'], $left));
    }

    public function lock($id, Request $request, CarryForwardService $carry)
    {
        $session = AcademicSession::findOrFail($id);
        $carry->lock($session, $request->user()->id);

        return back()->with('success', "Fees for {$session->name} are now closed: no payments, new assignments or price changes.");
    }

    public function unlock($id, CarryForwardService $carry)
    {
        $session = AcademicSession::findOrFail($id);
        $carry->unlock($session);

        return back()->with('success', "Fees for {$session->name} are open again.");
    }
}
