<?php

test('booking config has the platform defaults', function () {
    expect(config('booking.hold_minutes'))->toBe(10)
        ->and(config('booking.reminder_minutes'))->toBe([1440, 120])
        ->and(config('booking.max_advance_days'))->toBe(60);
});
