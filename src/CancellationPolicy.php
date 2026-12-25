<?php
declare(strict_types=1);
namespace App;

use DateTimeImmutable;

final class CancellationPolicy
{
    public function allows(DateTimeImmutable $now, DateTimeImmutable $checkIn): bool
    {
        return $checkIn->getTimestamp() - $now->getTimestamp() >= 48 * 3600;
    }
}