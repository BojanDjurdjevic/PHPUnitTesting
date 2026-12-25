<?php
declare(strict_types=1);
namespace App;

use InvalidArgumentException;

final class GuestCapacity
{
    public function accepts(int $guests, int $capacity): bool
    {
        if ($capacity < 1) {
            throw new InvalidArgumentException('Capacity must be positive.');
        }

        return $guests >= 1 && $guests <= $capacity;
    }
}