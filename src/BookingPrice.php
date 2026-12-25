<?php
declare(strict_types=1);
namespace App;

use InvalidArgumentException;
use OverflowException;

final class BookingPrice
{
    public function total(int $priceCents, int $nights): int
    {
        if($priceCents <= 0 || $nights <= 0) {
            throw new InvalidArgumentException('Positive price and nights required.');
        }
        if($priceCents > intdiv(PHP_INT_MAX, $nights)) {
            throw new OverflowException('Total exceed integer range.');
        }

        return $priceCents * $nights;
    }
}