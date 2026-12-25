<?php
declare(strict_types=1);

namespace App;

use App\Contracts\Clock;
use DateTimeImmutable;
use DateTimeZone;
use Override;

final class SystemClock implements Clock
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}