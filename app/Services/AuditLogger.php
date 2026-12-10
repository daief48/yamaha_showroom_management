<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * AuditLogger::log('updated', $bike, ['price' => ['old'=>1,'new'=>2]]);
     * Never throws: logging must not break a request.
     */
    public static function log(string $action, ?Model $subject = null, array $changes = [], ?int $userId = null): ?AuditLog
    {
        try {
            return AuditLog::create([
                'user_id' => $userId ?? auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? $subject->getMorphClass() : null,
                'subject_id' => $subject?->getKey(),
                'changes' => $changes ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
