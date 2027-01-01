<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A group of interchangeable resources a service needs, e.g. "1 of: Dr. A, Dr. B".
 * It has no business_id: reach it only through its service.
 *
 * @property int $id
 * @property string $service_id
 * @property string $label
 * @property int $quantity
 */
#[Fillable(['label', 'quantity'])]
class ServiceRequirement extends Model
{
    /**
     * @return BelongsTo<Service, $this>
     */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * @return BelongsToMany<Resource, $this>
     */
    public function resources(): BelongsToMany
    {
        return $this->belongsToMany(Resource::class, 'requirement_resource', 'requirement_id', 'resource_id')->orderBy('name');
    }
}
