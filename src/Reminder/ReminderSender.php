<?php

declare(strict_types=1);

namespace App\Reminder;

interface ReminderSender
{
    public function send(string $email, int $bookingId): void;
}