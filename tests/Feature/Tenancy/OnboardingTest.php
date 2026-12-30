<?php

use App\Actions\Businesses\CreateBusiness;
use App\Enums\MemberRole;
use App\Http\Middleware\SetCurrentBusiness;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Location;
use App\Models\User;
use App\Support\CurrentBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function onboardingForm(array $overrides = []): array
{
    return [
        'name' => 'Sunrise Clinic',
        'slug' => 'sunrise-clinic',
        'vertical' => 'clinic',
        'timezone' => 'Asia/Ho_Chi_Minh',
        'currency' => 'VND',
        'locale' => 'vi',
        'locationName' => 'District 1',
        'locationAddress' => '12 Le Loi',
        ...$overrides,
    ];
}

function submitOnboarding(User $user, array $form): Testable
{
    $component = Livewire::actingAs($user)->test('pages::onboarding');

    foreach ($form as $field => $value) {
        $component->set($field, $value);
    }

    return $component->call('create');
}

test('guests cannot open onboarding', function () {
    $this->get(route('onboarding'))->assertRedirect(route('login'));
});

test('the onboarding page renders', function () {
    $this->actingAs(User::factory()->create())->get(route('onboarding'))->assertOk();
});

test('the slug is suggested from the name', function () {
    Livewire::actingAs(User::factory()->create())
        ->test('pages::onboarding')
        ->set('name', 'Sân Cầu Lông 24')
        ->assertSet('slug', 'san-cau-long-24');
});

test('creating a business makes the user its owner with a first location', function () {
    $user = User::factory()->create();

    submitOnboarding($user, onboardingForm())
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $business = Business::where('slug', 'sunrise-clinic')->sole();
    app(CurrentBusiness::class)->set($business);

    expect($business->only(['name', 'timezone']))->toBe(['name' => 'Sunrise Clinic', 'timezone' => 'Asia/Ho_Chi_Minh'])
        ->and($user->roleIn($business))->toBe(MemberRole::Owner)
        ->and(Location::sole()->only(['name', 'address', 'timezone']))
        ->toBe(['name' => 'District 1', 'address' => '12 Le Loi', 'timezone' => 'Asia/Ho_Chi_Minh'])
        ->and(AuditLog::sole()->only(['action', 'user_id', 'subject_id']))
        ->toBe(['action' => 'business.created', 'user_id' => $user->id, 'subject_id' => $business->id])
        ->and(session(SetCurrentBusiness::SESSION_KEY))->toBe($business->id);
});

test('invalid onboarding input is rejected', function (array $overrides, string $field) {
    submitOnboarding(User::factory()->create(), onboardingForm($overrides))
        ->assertHasErrors($field);

    expect(Business::count())->toBe(0);
})->with([
    'reserved slug' => [['slug' => 'admin'], 'slug'],
    'slug with spaces' => [['slug' => 'sunrise clinic'], 'slug'],
    'unknown timezone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
    'offset instead of timezone' => [['timezone' => '+07:00'], 'timezone'],
    'unsupported currency' => [['currency' => 'EUR'], 'currency'],
    'unknown vertical' => [['vertical' => 'casino'], 'vertical'],
    'unknown locale' => [['locale' => 'fr'], 'locale'],
    'missing location name' => [['locationName' => ''], 'locationName'],
]);

test('a slug already taken is rejected', function () {
    Business::factory()->create(['slug' => 'sunrise-clinic']);

    submitOnboarding(User::factory()->create(), onboardingForm())
        ->assertHasErrors(['slug' => 'unique']);
});

test('a slug taken between validation and insert becomes a validation error', function () {
    Business::factory()->create(['slug' => 'sunrise-clinic']);

    app(CreateBusiness::class)->handle(User::factory()->create(), [
        'name' => 'Sunrise Clinic',
        'slug' => 'sunrise-clinic',
        'vertical' => 'clinic',
        'timezone' => 'Asia/Ho_Chi_Minh',
        'currency' => 'VND',
        'locale' => 'vi',
        'location_name' => 'District 1',
        'location_address' => null,
    ]);
})->throws(ValidationException::class);
