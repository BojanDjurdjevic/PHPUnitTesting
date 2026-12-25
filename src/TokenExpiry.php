<?php

declare(strict_types=1);

namespace App;

use App\Contracts\Clock;
use DateTimeImmutable;

final class TokenExpiry
{
    public function __construct(private Clock $clock) {}

    public function isExpired(DateTimeImmutable $expiresAt): bool
    {
        return $expiresAt <= $this->clock->now();
    }
}