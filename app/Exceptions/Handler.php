<?php

namespace App\Exceptions;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed for validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // The reference tables now carry unique indexes (see the
        // add_reference_data_unique_indexes migration). Without this, saving a duplicate
        // from a form that has no unique rule of its own would be a 500 page; with it the
        // user gets the form back and a message naming what already exists. Controllers
        // should still validate explicitly where they can, so the error lands on the field.
        $this->renderable(function (QueryException $e, $request) {
            if (!$this->isUniqueViolation($e)) {
                return null;
            }

            $message = $this->duplicateMessage($e);

            if ($request->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['name' => [$message]]], 422);
            }

            throw ValidationException::withMessages(['name' => $message]);
        });
    }

    private function isUniqueViolation(QueryException $e): bool
    {
        $text = strtolower($e->getMessage());

        return str_contains($text, 'unique constraint failed')      // SQLite
            || str_contains($text, 'duplicate entry')               // MySQL
            || str_contains($text, 'duplicate key value');          // Postgres
    }

    /** Turns the driver's constraint text into something a person can act on. */
    private function duplicateMessage(QueryException $e): string
    {
        if (preg_match('/academic_sessions_one_current_unique/i', $e->getMessage())) {
            return 'Another academic session is already the current one. Switch the current session instead of marking a second.';
        }

        // "UNIQUE constraint failed: student_houses.school_id, student_houses.name"
        if (preg_match('/unique constraint failed:\s*(.+)/i', $e->getMessage(), $m)) {
            $columns = collect(explode(',', $m[1]))
                ->map(fn ($c) => trim(explode('.', trim($c))[1] ?? trim($c)))
                ->reject(fn ($c) => in_array($c, ['school_id', 'class_id', 'fee_group_id'], true))
                ->filter()->unique();

            if ($columns->isNotEmpty()) {
                return 'This ' . $columns->implode(' and ') . ' is already used. Pick another, or edit the existing entry.';
            }
        }

        return 'This entry already exists. Pick another name, or edit the existing one.';
    }
}
