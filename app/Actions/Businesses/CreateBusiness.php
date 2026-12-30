<?php

namespace App\Actions\Businesses;

use App\Actions\Audit\RecordAudit;
use App\Enums\MemberRole;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates a business with the user as its owner and its first location,
 * and makes it the current business.
 */
final class CreateBusiness
{
    public function __construct(
        private CurrentBusiness $currentBusiness,
        private RecordAudit $recordAudit,
    ) {}

    /**
     * @param  array{name: string, slug: string, vertical: string, timezone: string, currency: string, locale: string, location_name: string, location_address: ?string}  $data
     */
    public function handle(User $owner, array $data): Business
    {
        try {
            return DB::transaction(function () use ($owner, $data) {
                $business = Business::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'vertical' => $data['vertical'],
                    'timezone' => $data['timezone'],
                    'currency' => $data['currency'],
                    'locale' => $data['locale'],
                ]);

                $business->members()->attach($owner, ['role' => MemberRole::Owner->value]);
                $this->currentBusiness->set($business);

                $location = Location::create([
                    'name' => $data['location_name'],
                    'address' => $data['location_address'],
                    'timezone' => $data['timezone'],
                ]);

                $this->recordAudit->handle('business.created', $owner, $business, ['location_id' => $location->id]);

                return $business;
            });
        } catch (UniqueConstraintViolationException) {
            // Another business took the slug between validation and insert.
            throw ValidationException::withMessages(['slug' => __('validation.unique', ['attribute' => 'slug'])]);
        }
    }
}
