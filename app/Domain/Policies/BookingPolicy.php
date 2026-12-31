<?php

namespace App\Domain\Policies;

/**
 * A business's booking rules: its `settings` JSON with platform defaults for anything
 * missing or invalid. Not to be confused with authorization policies in App\Policies.
 */
final readonly class BookingPolicy
{
    /**
     * @param  list<int>  $reminderMinutes
     */
    public function __construct(
        public int $holdMinutes,
        public int $minNoticeMinutes,
        public int $maxAdvanceDays,
        public int $cancelFreeUntilHours,
        public int $rescheduleUntilHours,
        public array $reminderMinutes,
    ) {}

    /**
     * @param  array<string, mixed>  $settings  the business's stored settings
     * @param  array<string, mixed>  $defaults  platform defaults (config/booking.php)
     */
    public static function fromSettings(array $settings, array $defaults): self
    {
        $int = function (string $key, int $min) use ($settings, $defaults): int {
            $value = $settings[$key] ?? null;

            /** @var int $default */
            $default = $defaults[$key];

            return is_int($value) && $value >= $min ? $value : $default;
        };

        $reminders = $settings['reminder_minutes'] ?? null;
        $validReminders = is_array($reminders) && array_is_list($reminders)
            && array_filter($reminders, fn (mixed $minutes) => ! is_int($minutes) || $minutes < 1) === [];

        /** @var list<int> $defaultReminders */
        $defaultReminders = $defaults['reminder_minutes'];

        return new self(
            holdMinutes: $int('hold_minutes', 1),
            minNoticeMinutes: $int('min_notice_minutes', 0),
            maxAdvanceDays: $int('max_advance_days', 1),
            cancelFreeUntilHours: $int('cancel_free_until_hours', 0),
            rescheduleUntilHours: $int('reschedule_until_hours', 0),
            reminderMinutes: $validReminders ? $reminders : $defaultReminders,
        );
    }

    /**
     * Turns comma-separated minutes ("60, 1440") into unique values, longest first.
     *
     * @return list<int>
     */
    public static function parseReminders(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        $minutes = array_unique(array_map(intval(...), explode(',', $text)));
        rsort($minutes);

        return $minutes;
    }

    /**
     * The settings as stored in `businesses.settings`.
     *
     * @return array{hold_minutes: int, min_notice_minutes: int, max_advance_days: int, cancel_free_until_hours: int, reschedule_until_hours: int, reminder_minutes: list<int>}
     */
    public function toSettings(): array
    {
        return [
            'hold_minutes' => $this->holdMinutes,
            'min_notice_minutes' => $this->minNoticeMinutes,
            'max_advance_days' => $this->maxAdvanceDays,
            'cancel_free_until_hours' => $this->cancelFreeUntilHours,
            'reschedule_until_hours' => $this->rescheduleUntilHours,
            'reminder_minutes' => $this->reminderMinutes,
        ];
    }
}
