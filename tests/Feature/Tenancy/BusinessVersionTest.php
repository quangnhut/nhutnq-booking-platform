<?php

use App\Actions\Businesses\IncrementBusinessVersion;
use App\Actions\Businesses\UpdateBookingSettings;
use App\Actions\Locations\UpdateLocation;
use App\Actions\PricingRules\CreatePricingRule;
use App\Actions\PricingRules\DeletePricingRule;
use App\Actions\PricingRules\UpdatePricingRule;
use App\Actions\Resources\CreateResource;
use App\Actions\Resources\UpdateResource;
use App\Actions\Services\CreateService;
use App\Actions\Services\UpdateService;
use App\Domain\Policies\BookingPolicy;
use App\Enums\DepositType;
use App\Enums\ResourceType;
use App\Models\Business;
use App\Models\Location;
use App\Models\PricingRule;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->other = Business::factory()->create();
    $this->owner = User::factory()->memberOf($this->business)->create();
    $this->location = Location::factory()->for($this->business)->create();
    $this->resource = Resource::factory()->at($this->location)->create();
    $this->service = Service::factory()->for($this->business)->requiring($this->resource)->create()->refresh();
    $this->rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);
    $this->withBusiness($this->business);

    $this->locationData = fn (array $changes = []) => [...$this->location->only('name', 'address', 'phone', 'timezone'), ...$changes];
    $this->resourceData = fn (array $changes = []) => [
        ...$this->resource->only('location_id', 'type', 'name', 'user_id', 'is_active'), ...$changes,
    ];
    $this->serviceData = fn (array $changes = []) => [...$this->service->only(
        'name', 'duration_minutes', 'buffer_before', 'buffer_after', 'slot_interval_minutes', 'price', 'deposit_type',
        'deposit_value', 'min_notice_minutes', 'max_advance_days', 'requires_approval', 'is_active',
    ), ...$changes];
    $this->requirements = $this->service->requirements()->with('resources')->get()->map(fn ($requirement) => [
        'label' => $requirement->label,
        'quantity' => $requirement->quantity,
        'resource_ids' => $requirement->resources->pluck('id')->all(),
    ])->all();
    $this->ruleData = fn (array $changes = []) => [...$this->rule->refresh()->only(
        'service_id', 'resource_id', 'weekdays', 'start_time', 'end_time', 'price', 'priority',
    ), ...$changes];
    $this->policy = fn (array $changes = []) => BookingPolicy::fromSettings($changes, config('booking'));
});

test('a change that affects free slots increments the version of this business only', function (Closure $change) {
    $change->call($this);

    expect($this->business->fresh()->version)->toBe(2)
        ->and($this->other->fresh()->version)->toBe(1);
})->with([
    'booking rules' => function () {
        app(UpdateBookingSettings::class)->handle($this->owner, $this->business, ($this->policy)(['hold_minutes' => 25]));
    },
    'location updated' => function () {
        app(UpdateLocation::class)->handle($this->owner, $this->location, ($this->locationData)(['timezone' => 'Asia/Tokyo']));
    },
    'resource created' => function () {
        app(CreateResource::class)->handle($this->owner, ($this->resourceData)(['type' => ResourceType::Room]));
    },
    'resource updated' => function () {
        app(UpdateResource::class)->handle($this->owner, $this->resource, ($this->resourceData)(['is_active' => false]));
    },
    'service created' => function () {
        app(CreateService::class)->handle($this->owner, ($this->serviceData)(), $this->requirements);
    },
    'service updated' => function () {
        app(UpdateService::class)->handle($this->owner, $this->service, ($this->serviceData)(['duration_minutes' => 95]), $this->requirements);
    },
    'pricing rule created' => function () {
        app(CreatePricingRule::class)->handle($this->owner, ($this->ruleData)());
    },
    'pricing rule updated' => function () {
        app(UpdatePricingRule::class)->handle($this->owner, $this->rule, ($this->ruleData)(['price' => 1]));
    },
    'pricing rule deleted' => function () {
        app(DeletePricingRule::class)->handle($this->owner, $this->rule);
    },
]);

test('saving without changes keeps the version', function () {
    app(UpdateBookingSettings::class)->handle($this->owner, $this->business, ($this->policy)());
    app(UpdateLocation::class)->handle($this->owner, $this->location, ($this->locationData)());
    app(UpdateResource::class)->handle($this->owner, $this->resource, ($this->resourceData)());
    app(UpdateService::class)->handle($this->owner, $this->service, ($this->serviceData)(), $this->requirements);
    app(UpdatePricingRule::class)->handle($this->owner, $this->rule, ($this->ruleData)());

    expect($this->business->fresh()->version)->toBe(1);
});

test('a refused or rolled back change keeps the version', function () {
    $invalid = ($this->serviceData)(['deposit_type' => DepositType::Percent, 'deposit_value' => 200]);

    expect(fn () => app(UpdateService::class)->handle($this->owner, $this->service, $invalid, $this->requirements))
        ->toThrow(ValidationException::class);

    DB::beginTransaction();
    app(IncrementBusinessVersion::class)->handle();
    DB::rollBack();

    expect($this->business->fresh()->version)->toBe(1);
});
