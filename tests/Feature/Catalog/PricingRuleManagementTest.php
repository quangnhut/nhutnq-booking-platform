<?php

use App\Domain\Pricing\Money;
use App\Enums\Currency;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\PricingRule;
use App\Models\Resource;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->business = Business::factory()->create();
    $this->court = Resource::factory()->for($this->business)->create(['name' => 'Court 1', 'type' => 'court']);
    $this->service = Service::factory()->for($this->business)->requiring($this->court)->create(['name' => 'Court rental']);
    $this->manager = User::factory()->memberOf($this->business, 'manager')->create();
    $this->withBusiness($this->business);
});

/**
 * The rule form filled in for weekday evenings, without a service or resource.
 */
function pricingRuleForm(User $user): Testable
{
    return Livewire::actingAs($user)
        ->test('pages::app.pricing-rules.form')
        ->set('weekdays', ['5', '1'])
        ->set('startTime', '17:00')
        ->set('endTime', '21:00')
        ->set('price', '300.000')
        ->set('priority', '5');
}

test('a manager adds a rule for a service, a resource or both', function (bool $service, bool $resource) {
    pricingRuleForm($this->manager)
        ->set('serviceId', $service ? $this->service->id : '')
        ->set('resourceId', $resource ? $this->court->id : '')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('app.pricing-rules.index'));

    $rule = PricingRule::sole();

    expect($rule->business_id)->toBe($this->business->id)
        ->and($rule->service_id)->toBe($service ? $this->service->id : null)
        ->and($rule->resource_id)->toBe($resource ? $this->court->id : null)
        ->and($rule->weekdays)->toBe([1, 5])
        ->and([$rule->start_time, $rule->end_time])->toBe(['17:00:00', '21:00:00'])
        ->and([$rule->price, $rule->priority])->toBe([300000, 5])
        ->and(AuditLog::where('action', 'pricing_rule.created')->sole()->subject_id)->toBe((string) $rule->id);
})->with([
    'service' => [true, false],
    'resource' => [false, true],
    'both' => [true, true],
]);

test('pricing rule input is validated', function (string $field, mixed $value) {
    pricingRuleForm($this->manager)
        ->set('serviceId', $this->service->id)
        ->set($field, $value)
        ->call('save')
        ->assertHasErrors($field);

    expect(PricingRule::count())->toBe(0);
})->with([
    'no service or resource' => ['serviceId', ''],
    'no weekdays' => ['weekdays', []],
    'end before start' => ['endTime', '16:00'],
    'empty window' => ['endTime', '17:00'],
    'invalid time' => ['startTime', '25:00'],
    'invalid price' => ['price', '1.5'],
    'missing priority' => ['priority', ''],
]);

test('an unknown weekday is refused', function () {
    pricingRuleForm($this->manager)
        ->set('serviceId', $this->service->id)
        ->set('weekdays', ['8'])
        ->call('save')
        ->assertHasErrors('weekdays.0');
});

test('a window can end at midnight', function () {
    pricingRuleForm($this->manager)
        ->set('serviceId', $this->service->id)
        ->set('endTime', '00:00')
        ->call('save')
        ->assertHasNoErrors();
});

test('another business\'s service or resource is refused', function () {
    pricingRuleForm($this->manager)
        ->set('serviceId', Service::factory()->create()->id)
        ->set('resourceId', Resource::factory()->create()->id)
        ->call('save')
        ->assertHasErrors(['serviceId', 'resourceId']);
});

test('a rule for a resource the service does not use is refused', function () {
    $unused = Resource::factory()->for($this->business)->create();
    $rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);

    pricingRuleForm($this->manager)
        ->set('serviceId', $this->service->id)
        ->set('resourceId', $unused->id)
        ->call('save')
        ->assertHasErrors('resourceId');

    Livewire::test('pages::app.pricing-rules.form', ['pricingRule' => $rule])
        ->set('resourceId', $unused->id)
        ->call('save')
        ->assertHasErrors('resourceId');

    expect(PricingRule::sole()->resource_id)->toBeNull();
});

test('a rule keeps its currency when the business currency changes', function () {
    pricingRuleForm($this->manager)->set('serviceId', $this->service->id)->call('save')->assertHasNoErrors();
    $this->business->update(['currency' => Currency::Usd]);

    expect(PricingRule::sole()->money())->toEqual(new Money(300000, Currency::Vnd));
    Livewire::test('pages::app.pricing-rules.index')->assertSee('300.000 ₫');
    Livewire::test('pages::app.pricing-rules.form', ['pricingRule' => PricingRule::sole()])
        ->assertSet('price', '300000')
        ->assertSee('Price (VND)');
});

test('editing logs only what changed', function () {
    $rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);

    $form = fn () => Livewire::actingAs($this->manager)->test('pages::app.pricing-rules.form', ['pricingRule' => $rule->fresh()]);

    $form()->call('save')->assertHasNoErrors();
    expect(AuditLog::count())->toBe(0);

    $form()->set('price', '350000')->call('save')->assertHasNoErrors();
    expect($rule->fresh()->price)->toBe(350000)
        ->and(AuditLog::where('action', 'pricing_rule.updated')->sole()->meta)->toBe(['changed' => ['price']]);
});

test('a manager sees and deletes a rule', function () {
    $rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);

    $this->actingAs($this->manager)
        ->get(route('app.pricing-rules.index'))
        ->assertOk()
        ->assertSeeInOrder(['Court rental', 'Mon, Tue, Wed, Thu, Fri', '17:00–21:00', '300.000 ₫']);

    Livewire::test('pages::app.pricing-rules.index')->call('delete', $rule->id)->assertHasNoErrors();

    expect(PricingRule::count())->toBe(0)
        ->and(AuditLog::where('action', 'pricing_rule.deleted')->sole()->subject_id)->toBe((string) $rule->id);
});

test('staff cannot open pricing pages', function (string $route) {
    $rule = PricingRule::factory()->for($this->business)->create();

    $this->actingAs(User::factory()->memberOf($this->business, 'staff')->create())
        ->get(route($route, $rule))
        ->assertForbidden();
})->with(['app.pricing-rules.index', 'app.pricing-rules.create', 'app.pricing-rules.edit']);

test('business B cannot see, edit or delete business A\'s rule', function () {
    $rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);
    $b = Business::factory()->create();
    // Also a member of A, so only the selected business keeps the data apart.
    $user = User::factory()->memberOf($b)->memberOf($this->business)->create();

    $this->actingAs($user)->withBusiness($b);

    $this->get(route('app.pricing-rules.index'))->assertOk()->assertDontSee('Court rental');
    $this->get(route('app.pricing-rules.edit', $rule))->assertNotFound();
    Livewire::test('pages::app.pricing-rules.index')->call('delete', $rule->id)->assertNotFound();

    expect(PricingRule::withoutGlobalScopes()->count())->toBe(1);
});

test('saving or deleting a rule is refused after switching business', function () {
    $rule = PricingRule::factory()->for($this->business)->create(['service_id' => $this->service->id]);
    $b = Business::factory()->create();
    $this->manager->businesses()->attach($b, ['role' => 'owner']);
    $form = pricingRuleForm($this->manager)->set('serviceId', $this->service->id);
    $list = Livewire::test('pages::app.pricing-rules.index');

    $this->withBusiness($b);
    $form->call('save')->assertStatus(409);
    $list->call('delete', $rule->id)->assertStatus(409);

    expect(PricingRule::withoutGlobalScopes()->pluck('id')->all())->toBe([$rule->id]);
});
