<?php

declare(strict_types=1);

namespace App\Reminder;

interface BookingReminderLookup
{
    public function findById(int $bookingId): ?ReminderBooking;
}