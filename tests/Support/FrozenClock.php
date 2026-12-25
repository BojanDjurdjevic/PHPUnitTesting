<?php
declare(strict_types=1);

namespace Tests\Support;

use App\Contracts\Clock;
use DateTimeImmutable;
use Override;

final class FrozenClock implements Clock
{
    public function __construct(private DateTimeImmutable $time) {}

    #[Override]
    public function now(): DateTimeImmutable
    {
        return $this->time;
    }
}