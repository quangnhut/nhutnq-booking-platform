<?php

namespace App\Actions\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes an audit log row for the current business.
 */
final class RecordAudit
{
    /**
     * @param  array<string, mixed>  $meta  ids, keys and enum values only; never names, emails or phone numbers
     */
    public function handle(string $action, ?User $by, ?Model $subject = null, array $meta = []): AuditLog
    {
        return AuditLog::create([
            'user_id' => $by?->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'meta' => $meta === [] ? null : $meta,
        ]);
    }
}
