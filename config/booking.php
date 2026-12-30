<?php

/*
| Platform-wide booking defaults. A business can override these in its
| `businesses.settings` JSON, read through the BookingPolicy value object.
*/

return [

    // How long a held slot stays reserved before the customer confirms.
    'hold_minutes' => 10,

    // Send reminders this many minutes before the booking starts (24 h and 2 h).
    'reminder_minutes' => [1440, 120],

    // How far ahead customers can book.
    'max_advance_days' => 60,

    // The earliest a customer can book before the start time.
    'min_notice_minutes' => 120,

    // Customers can cancel for free until this many hours before the start.
    'cancel_free_until_hours' => 24,

    // Customers can reschedule until this many hours before the start.
    'reschedule_until_hours' => 12,

    // Words a business slug cannot be, so they stay free for platform routes.
    'reserved_slugs' => ['app', 'api', 'admin'],

];
