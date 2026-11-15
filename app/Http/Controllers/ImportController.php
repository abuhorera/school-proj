<?php

namespace App\Http\Controllers;

use App\Models\FeeImport;
use App\Models\School;
use App\Models\AcademicSession;
use App\Services\Fees\FeeImportService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Import Center. GET = fees.view, checking a file = fees.configure,
 * importing and undoing = fees.concession.approve (config/permissions.php).
 */
class ImportController extends Controller
{
    public function index()
    {
        return view('fees.imports', [
            'school' => School::first(),
            'imports' => FeeImport::orderByDesc('id')->take(30)->get(['id', 'type', 'filename', 'status', 'row_count', 'error_count', 'total_amount', 'created_by', 'imported_at', 'rolled_back_at', 'created_at']),
            'sessions' => AcademicSession::orderByDesc('is_current')->orderByDesc('id')->get(['id', 'name', 'fees_locked_at']),
            'types' => FeeImport::TYPES,
            'columns' => FeeImportService::COLUMNS,
        ]);
    }

    public function template(string $type, FeeImportService $service)
    {
        abort_unless(isset(FeeImportService::COLUMNS[$type]), 404);

        return response($service->template($type), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"fee-import-{$type}.csv\"",
        ]);
    }

    public function check(Request $request, FeeImportService $service)
    {
        $data = $request->validate([
            'type' => 'required|string|max:30',
            'file' => 'required|file|max:2048',
            'session_id' => 'nullable|integer',
            'due_date' => 'nullable|date',
        ], ['file.required' => 'Choose a CSV file.', 'file.max' => 'The file is bigger than 2 MB. Split it into smaller files.']);

        $file = $request->file('file');
        $csv = (string) file_get_contents($file->getRealPath());
        if (!mb_check_encoding($csv, 'UTF-8')) {
            $csv = mb_convert_encoding($csv, 'UTF-8', 'Windows-1252'); // Excel "CSV" on Windows
        }

        $import = $service->check($data['type'], $file->getClientOriginalName(), $csv, isset($data['session_id']) ? (int) $data['session_id'] : null, $data['due_date'] ?? null, $request->user()->id);

        return redirect()->route('fees.imports.show', $import->id);
    }

    public function show($id)
    {
        $import = FeeImport::findOrFail($id);
        $report = collect($import->report());

        return view('fees.import_show', [
            'school' => School::first(), 'import' => $import,
            'rows' => $report->take(500), 'hiddenRows' => max(0, $report->count() - 500),
            'okCount' => $report->where('status', 'ok')->count(),
            'session' => $import->session_id ? AcademicSession::find($import->session_id) : null,
        ]);
    }

    public function import($id, Request $request, FeeImportService $service)
    {
        $import = $service->import(FeeImport::findOrFail($id), $request->user()->id);

        return redirect()->route('fees.imports.show', $import->id)
            ->with('success', "Imported {$import->row_count} row(s), ₹" . number_format((float) $import->total_amount, 2) . ' in total.');
    }

    public function rollback($id, Request $request, FeeImportService $service)
    {
        $request->validate(['note' => 'required|string|min:3|max:500'], ['note.required' => 'Write why the import is being undone.']);
        $undone = $service->rollback(FeeImport::findOrFail($id), $request->note, $request->user()->id);

        return redirect()->route('fees.imports.show', $id)->with('success', "Import undone: {$undone} record(s) removed or reverted.");
    }

    public function discard($id)
    {
        $import = FeeImport::findOrFail($id);
        if ($import->status !== FeeImport::CHECKED) {
            throw ValidationException::withMessages(['import' => 'Only a file that has not been imported can be discarded.']);
        }
        $import->delete();

        return redirect()->route('fees.imports')->with('success', 'Checked file discarded. Nothing was imported.');
    }
}
