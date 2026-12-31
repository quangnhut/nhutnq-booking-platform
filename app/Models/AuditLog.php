<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An append-only record of who changed what in a business. `meta` never holds personal data.
 *
 * @property int $id
 * @property string $business_id
 * @property int|null $user_id
 * @property string $action
 * @property string|null $subject_type
 * @property string|null $subject_id
 * @property array<string, mixed>|null $meta
 * @property CarbonImmutable $created_at
 */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'meta'])]
class AuditLog extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
