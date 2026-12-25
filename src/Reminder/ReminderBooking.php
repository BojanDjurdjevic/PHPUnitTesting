<?php

declare(strict_types=1);

namespace App\Reminder;

use DateTimeImmutable;

final readonly class ReminderBooking
{
    public function __construct(
        public int $id,
        public string $email,
        public string $status,
        public DateTimeImmutable $checkInAt
    ) {
    }
}