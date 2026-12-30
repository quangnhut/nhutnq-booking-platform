<?php

use App\Rules\ValidSlug;
use Tests\TestCase;

uses(TestCase::class);

function slugErrors(mixed $slug): array
{
    $errors = [];
    (new ValidSlug)->validate('slug', $slug, function (string $message) use (&$errors) {
        $errors[] = $message;
    });

    return $errors;
}

test('URL-safe slugs pass', function (string $slug) {
    expect(slugErrors($slug))->toBe([]);
})->with(['demo-clinic', 'abc', 'court-24', 'a1b2c3', str_repeat('a', 63)]);

test('slugs that are not URL-safe fail', function (mixed $slug) {
    expect(slugErrors($slug))->not->toBe([]);
})->with([
    'uppercase' => 'Demo-Clinic',
    'space' => 'demo clinic',
    'accent' => 'phòng-khám',
    'underscore' => 'demo_clinic',
    'double hyphen' => 'demo--clinic',
    'leading hyphen' => '-demo',
    'trailing hyphen' => 'demo-',
    'slash' => 'demo/clinic',
    'too short' => 'ab',
    'too long' => str_repeat('a', 64),
    'not a string' => 123,
]);

test('reserved words fail', function (string $slug) {
    expect(slugErrors($slug))->toBe(['The :attribute is reserved.']);
})->with(['app', 'api', 'admin']);
