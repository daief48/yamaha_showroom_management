<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;

/**
 * Add `use Auditable;` to a model to log created/updated/deleted into audit_logs.
 * Override `$auditExcept` (array) to hide noisy/sensitive attributes.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => AuditLogger::log('created', $m, $m->auditAttributes($m->getAttributes())));
        static::updated(function ($m) {
            $changes = [];
            foreach ($m->getChanges() as $k => $new) {
                if ($k === 'updated_at') {
                    continue;
                }
                $changes[$k] = ['old' => $m->getOriginal($k), 'new' => $new];
            }
            if ($changes) {
                AuditLogger::log('updated', $m, $m->auditAttributes($changes));
            }
        });
        static::deleted(fn ($m) => AuditLogger::log('deleted', $m, []));
    }

    protected function auditAttributes(array $attrs): array
    {
        $except = array_merge(['password', 'remember_token', 'updated_at', 'created_at'], $this->auditExcept ?? []);

        return array_diff_key($attrs, array_flip($except));
    }
}
