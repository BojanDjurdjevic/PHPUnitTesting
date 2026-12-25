<?php

declare(strict_types=1);

namespace App\Reminder;

use App\Contracts\Clock;

final class BookingReminderService
{
    private const REMINDER_WINDOW_SECONDS = 24 * 60 * 60;

    public function __construct(
        private readonly BookingReminderLookup $bookings,
        private readonly Clock $clock,
        private readonly ReminderSender $sender
    ) {
    }

    public function send(int $bookingId): bool
    {
        $booking = $this->bookings->findById($bookingId);

        if ($booking === null) {
            return false;
        }

        if ($booking->status !== 'confirmed') {
            return false;
        }

        $secondsUntilCheckIn =
            $booking->checkInAt->getTimestamp()
            - $this->clock->now()->getTimestamp();

        if (
            $secondsUntilCheckIn <= 0
            || $secondsUntilCheckIn > self::REMINDER_WINDOW_SECONDS
        ) {
            return false;
        }
        
        $this->sender->send(
            $booking->email,
            $booking->id
        ); 

        return true;
    }
}