<?php

use App\Domain\Policies\BookingPolicy;

const BOOKING_POLICY_DEFAULTS = [
    'hold_minutes' => 10,
    'min_notice_minutes' => 120,
    'max_advance_days' => 60,
    'cancel_free_until_hours' => 24,
    'reschedule_until_hours' => 12,
    'reminder_minutes' => [1440, 120],
];

test('empty settings use every default', function () {
    expect(BookingPolicy::fromSettings([], BOOKING_POLICY_DEFAULTS)->toSettings())->toBe(BOOKING_POLICY_DEFAULTS);
});

test('stored settings override the defaults', function () {
    $settings = [
        'hold_minutes' => 15,
        'min_notice_minutes' => 0,
        'max_advance_days' => 30,
        'cancel_free_until_hours' => 48,
        'reschedule_until_hours' => 6,
        'reminder_minutes' => [60],
    ];

    expect(BookingPolicy::fromSettings($settings, BOOKING_POLICY_DEFAULTS)->toSettings())->toBe($settings);
});

test('a missing key falls back while the others are kept', function () {
    $policy = BookingPolicy::fromSettings(['hold_minutes' => 20], BOOKING_POLICY_DEFAULTS);

    expect($policy->holdMinutes)->toBe(20)
        ->and($policy->maxAdvanceDays)->toBe(60)
        ->and($policy->reminderMinutes)->toBe([1440, 120]);
});

test('invalid values fall back to the default', function (string $key, mixed $value) {
    $policy = BookingPolicy::fromSettings([$key => $value], BOOKING_POLICY_DEFAULTS);

    expect($policy->toSettings()[$key])->toBe(BOOKING_POLICY_DEFAULTS[$key]);
})->with([
    'null' => ['hold_minutes', null],
    'string' => ['hold_minutes', '15'],
    'float' => ['max_advance_days', 1.5],
    'zero hold' => ['hold_minutes', 0],
    'negative notice' => ['min_notice_minutes', -5],
    'zero advance days' => ['max_advance_days', 0],
    'reminders not a list' => ['reminder_minutes', ['a' => 60]],
    'reminders with a string' => ['reminder_minutes', [60, 'soon']],
    'reminders with zero' => ['reminder_minutes', [0]],
    'reminders as a number' => ['reminder_minutes', 60],
]);

test('an empty reminder list means no reminders', function () {
    expect(BookingPolicy::fromSettings(['reminder_minutes' => []], BOOKING_POLICY_DEFAULTS)->reminderMinutes)->toBe([]);
});

test('reminder text becomes unique minutes, longest first', function (string $text, array $expected) {
    expect(BookingPolicy::parseReminders($text))->toBe($expected);
})->with([
    'sorted' => ['60, 1440', [1440, 60]],
    'duplicates' => ['60,1440 , 60', [1440, 60]],
    'single' => [' 30 ', [30]],
    'empty' => ['', []],
    'only spaces' => ['   ', []],
]);
