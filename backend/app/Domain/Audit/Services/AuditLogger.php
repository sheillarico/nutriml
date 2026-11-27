<?php

namespace App\Domain\Audit\Services;

use App\Domain\Audit\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/** Records who did what (logins, imports, exports, manual entries) for data-privacy accountability. */
final class AuditLogger
{
    public function log(string $action, ?Model $subject = null, array $meta = []): void
    {
        AuditLog::create([
            'user_id'      => auth()->id(),
            'action'       => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id'   => $subject?->getKey(),
            'ip_address'   => request()->ip(),
            'meta'         => $meta === [] ? null : $meta,
        ]);
    }
}
