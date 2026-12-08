<?php

namespace App\Http\Controllers;

use App\Models\FeePayment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFeeAllocation;
use App\Services\Fees\ReceiptLinker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Data Review: records the system cannot judge by itself. Nothing is fixed silently; a person
 * either puts the record right with the normal tools, applies a stray receipt to a fee, or
 * writes down why it is fine as it is. GET = fees.view, marking = fees.configure,
 * applying a receipt = fees.void (config/permissions.php).
 */
class DataReviewController extends Controller
{
    public const KINDS = ['item', 'receipt', 'student', 'concession'];

    public function index()
    {
        $reviewed = fn (string $kind) => DB::table('fee_review_marks')->where('kind', $kind)->pluck('subject_id');

        // 1. Fee items flagged for review, with what the receipts say about them.
        $items = StudentFeeAllocation::with(['student', 'feeMaster.feeType'])->where('needs_review', true)->orderBy('student_id')->orderBy('id')->get();
        $receiptSums = DB::table('fee_payment_items as i')->join('fee_payments as p', 'p.id', '=', 'i.fee_payment_id')
            ->where('p.status', '!=', FeePayment::STATUS_VOIDED)->whereIn('i.allocation_id', $items->pluck('id'))
            ->groupBy('i.allocation_id')->selectRaw('i.allocation_id, SUM(i.amount) as total')->pluck('total', 'allocation_id');
        $itemRows = $items->map(fn ($a) => (object) [
            'item' => $a, 'receipts' => round((float) ($receiptSums[$a->id] ?? 0), 2),
        ]);

        // 2. Receipts that were taken but never applied to a fee item.
        $strays = FeePayment::with('student')->whereNull('allocation_id')->whereDoesntHave('items')->where('advance_amount', '<=', 0)
            ->whereNotIn('id', $reviewed('receipt'))->orderBy('student_id')->orderBy('id')->get();
        $candidates = StudentFeeAllocation::with('feeMaster.feeType')->whereIn('student_id', $strays->pluck('student_id'))
            ->whereIn('status', StudentFeeAllocation::OUTSTANDING)->get()->filter(fn ($a) => $a->balance > 0)->groupBy('student_id');

        // 3. Active students with no fees at all.
        $noFees = Student::where('status', 'active')->whereDoesntHave('feeAllocations')->whereNotIn('id', $reviewed('student'))->orderBy('first_name')->get();

        // 4. Concessions given without a discount type.
        $untyped = StudentFeeAllocation::with(['student', 'feeMaster.feeType'])->where('discount_amount', '>', 0)->whereNull('fee_discount_id')
            ->whereNotIn('id', $reviewed('concession'))->orderBy('student_id')->get();

        $recent = DB::table('fee_review_marks')
            ->leftJoin('users', 'users.id', '=', 'fee_review_marks.user_id')
            ->select('fee_review_marks.*', 'users.name as reviewer_name')
            ->orderByDesc('fee_review_marks.id')
            ->take(15)
            ->get();

        return view('fees.data_review', [
            'school' => School::first(), 'itemRows' => $itemRows, 'strays' => $strays, 'candidates' => $candidates,
            'noFees' => $noFees, 'untyped' => $untyped, 'recent' => $recent, 'voidReasons' => FeePayment::VOID_REASONS,
            'openCount' => $itemRows->count() + $strays->count() + $noFees->count() + $untyped->count(),
        ]);
    }

    /** "This is fine as it is": one note for the ticked records of one kind. */
    public function mark(Request $request)
    {
        $data = $request->validate([
            'kind' => 'required|in:' . implode(',', self::KINDS),
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
            'note' => 'required|string|min:3|max:500',
        ], ['ids.required' => 'Tick at least one record.', 'note.required' => 'Write why this is fine as it is.']);

        DB::transaction(function () use ($data, $request) {
            foreach (array_unique($data['ids']) as $id) {
                DB::table('fee_review_marks')->updateOrInsert(
                    ['kind' => $data['kind'], 'subject_id' => $id],
                    ['note' => $data['note'], 'user_id' => $request->user()->id, 'created_at' => now()]
                );
                if ($data['kind'] === 'item') {
                    // Through the model, so the change is in the audit log with the person's name.
                    StudentFeeAllocation::whereKey($id)->get()->each(fn ($a) => $a->update(['needs_review' => false]));
                }
            }
        });

        return back()->with('success', count(array_unique($data['ids'])) . ' record(s) marked as reviewed. The note is kept.');
    }

    public function applyReceipt($id, Request $request, ReceiptLinker $linker)
    {
        $data = $request->validate(['allocation_id' => 'required|integer'], ['allocation_id.required' => 'Choose the fee this receipt paid for.']);
        $linker->apply(FeePayment::findOrFail($id), (int) $data['allocation_id'], $request->user()->id);

        return back()->with('success', 'Receipt applied to the fee. The fee now counts it as paid.');
    }
}
