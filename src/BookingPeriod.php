<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;

final class BookingPeriod
{
    public function __construct(
        private readonly DateTimeImmutable $checkIn,
        private readonly DateTimeImmutable $checkOut
    ) {
        if ($this->checkOut <= $this->checkIn) {
            throw new InvalidArgumentException(
                'Check-out must be after check-in.'
            );
        }
    }

    public function nights(): int
    {
        return (int) $this->checkIn
            ->diff($this->checkOut)
            ->format('%a');
    }

    public function overlaps(self $other): bool
    {
        return $this->checkIn < $other->checkOut
            && $this->checkOut > $other->checkIn;
    }
}