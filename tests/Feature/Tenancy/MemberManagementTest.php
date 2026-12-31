<?php

use App\Actions\Members\ChangeMemberRole;
use App\Enums\MemberRole;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Notifications\AddedToBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    $this->business = Business::factory()->create();
    $this->owner = User::factory()->memberOf($this->business, MemberRole::Owner)->create(['name' => 'Olivia Owner']);
    $this->withBusiness($this->business);
});

test('only owners can open the members page', function (MemberRole $role, int $status) {
    $user = $role === MemberRole::Owner
        ? $this->owner
        : User::factory()->memberOf($this->business, $role)->create();

    $this->actingAs($user)->get(route('app.members'))->assertStatus($status);
})->with([
    'owner' => [MemberRole::Owner, 200],
    'manager' => [MemberRole::Manager, 403],
    'staff' => [MemberRole::Staff, 403],
]);

test('an owner adds an existing user by email with a role', function () {
    $invitee = User::factory()->create(['email' => 'nam@example.com']);

    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->set('email', 'NAM@example.com')
        ->set('role', 'manager')
        ->call('invite')
        ->assertHasNoErrors();

    expect($invitee->roleIn($this->business))->toBe(MemberRole::Manager)
        ->and(AuditLog::where('action', 'member.added')->sole()->meta)->toBe(['role' => 'manager']);
    Notification::assertSentTo($invitee, AddedToBusiness::class);
});

test('an email without an account is rejected', function () {
    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->set('email', 'nobody@example.com')
        ->call('invite')
        ->assertHasErrors('email');

    Notification::assertNothingSent();
});

test('an existing member cannot be added twice', function () {
    $staff = User::factory()->memberOf($this->business, MemberRole::Staff)->create();

    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->set('email', $staff->email)
        ->set('role', 'manager')
        ->call('invite')
        ->assertHasErrors('email');

    expect($staff->roleIn($this->business))->toBe(MemberRole::Staff);
});

test('an owner changes a member\'s role', function () {
    $staff = User::factory()->memberOf($this->business, MemberRole::Staff)->create();

    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->call('changeRole', $staff->id, 'manager')
        ->assertHasNoErrors();

    expect($staff->roleIn($this->business))->toBe(MemberRole::Manager)
        ->and(AuditLog::where('action', 'member.role_changed')->sole()->meta)->toEqual(['from' => 'staff', 'to' => 'manager']);
});

test('an owner removes a member', function () {
    $staff = User::factory()->memberOf($this->business, MemberRole::Staff)->create();

    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->call('remove', $staff->id)
        ->assertHasNoErrors();

    expect($staff->roleIn($this->business))->toBeNull()
        ->and(AuditLog::where('action', 'member.removed')->exists())->toBeTrue();
});

test('the last owner cannot be demoted or removed', function (string $method, array $args) {
    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->call($method, $this->owner->id, ...$args)
        ->assertHasErrors('member');

    expect($this->owner->roleIn($this->business))->toBe(MemberRole::Owner);
})->with([
    'demote' => ['changeRole', ['manager']],
    'remove' => ['remove', []],
]);

test('an owner can step down when another owner remains', function () {
    User::factory()->memberOf($this->business, MemberRole::Owner)->create();

    app(ChangeMemberRole::class)->handle($this->owner, $this->business, $this->owner, MemberRole::Manager);

    expect($this->owner->roleIn($this->business))->toBe(MemberRole::Manager);
});

test('the second of two owners cannot demote the remaining owner', function () {
    $second = User::factory()->memberOf($this->business, MemberRole::Owner)->create();
    $action = app(ChangeMemberRole::class);

    $action->handle($this->owner, $this->business, $second, MemberRole::Staff);

    expect(fn () => $action->handle($second, $this->business, $this->owner, MemberRole::Staff))
        ->toThrow(ValidationException::class);
});

test('business B cannot see business A\'s members', function () {
    $other = Business::factory()->create();
    $otherOwner = User::factory()->memberOf($other, MemberRole::Owner)->create();

    $this->actingAs($otherOwner)
        ->withBusiness($other)
        ->get(route('app.members'))
        ->assertOk()
        ->assertDontSee('Olivia Owner');
});

test('business B cannot change or remove business A\'s members', function (string $method, array $args) {
    $other = Business::factory()->create();
    $otherOwner = User::factory()->memberOf($other, MemberRole::Owner)->create();
    $this->withBusiness($other);

    Livewire::actingAs($otherOwner)
        ->test('pages::app.members')
        ->call($method, $this->owner->id, ...$args)
        ->assertNotFound();

    expect($this->owner->roleIn($this->business))->toBe(MemberRole::Owner);
})->with([
    'change role' => ['changeRole', ['staff']],
    'remove' => ['remove', []],
]);

test('an unknown role is refused', function () {
    $staff = User::factory()->memberOf($this->business, MemberRole::Staff)->create();

    Livewire::actingAs($this->owner)
        ->test('pages::app.members')
        ->call('changeRole', $staff->id, 'superuser')
        ->assertStatus(422);

    expect($staff->roleIn($this->business))->toBe(MemberRole::Staff);
});
