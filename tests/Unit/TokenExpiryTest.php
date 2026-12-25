<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\TokenExpiry;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tests\Support\FrozenClock;

final class TokenExpiryTest extends TestCase
{
    public function testTokenExpiresExactlyAtDeadline(): void
    {
        $time = new DateTimeImmutable('2027-01-10T10:00:00+00:00');
        $service = new TokenExpiry(new FrozenClock($time));
        self::assertTrue($service->isExpired($time));
    }

    public function testTokenIsExpiredOneSecondBeforeDeadline(): void
    {
        $time = new DateTimeImmutable('2027-01-10T10:00:00+00:00');
        $service = new TokenExpiry(new FrozenClock($time));
        self::assertTrue($service->isExpired($time->modify('-1 second')));
    }

    public function testTokenIsNotExpiredOneSecondAfterDeadline(): void
    {
        $time = new DateTimeImmutable('2027-01-10T10:00:00+00:00');
        $service = new TokenExpiry(new FrozenClock($time));
        self::assertFalse($service->isExpired($time->modify('+1 second')));
    }
}