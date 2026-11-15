<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Records every create / update / delete of the model in audit_logs, with the
 * user, the changed fields before and after, the URL and the IP.
 *
 * Writes go through the same database connection, so a change that is rolled
 * back is not logged either. Secrets (PINs, passwords) are never stored.
 */
trait Auditable
{
    /** Fields never written to the log. Override with $auditExclude on the model. */
    protected static array $auditAlwaysExclude = ['password', 'pin', 'remember_token', 'created_at', 'updated_at'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $m) => static::writeAudit($m, 'created', [], $m->getAttributes()));

        static::updated(function (Model $m) {
            $changes = $m->getChanges();
            if (!$changes) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            static::writeAudit($m, 'updated', $old, $changes);
        });

        static::deleted(fn (Model $m) => static::writeAudit($m, 'deleted', $m->getOriginal(), []));
    }

    private static function writeAudit(Model $m, string $event, array $old, array $new): void
    {
        $exclude = array_merge(static::$auditAlwaysExclude, property_exists($m, 'auditExclude') ? $m->auditExclude : []);
        $old = array_diff_key($old, array_flip($exclude));
        $new = array_diff_key($new, array_flip($exclude));
        if ($event === 'updated' && !$new) {
            return; // only timestamps or secrets changed
        }

        $request = app()->runningInConsole() && !app()->runningUnitTests() ? null : request();
        $user = Auth::user();

        AuditLog::create([
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'event' => $event,
            'auditable_type' => $m->getMorphClass(),
            'auditable_id' => $m->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'url' => $request ? mb_substr($request->method() . ' ' . $request->path(), 0, 500) : 'console',
            'ip_address' => $request?->ip(),
        ]);
    }
}
