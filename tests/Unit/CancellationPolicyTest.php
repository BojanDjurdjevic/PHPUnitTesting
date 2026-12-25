<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\CancellationPolicy;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class CancellationPolicyTest extends TestCase
{
    public function testAllowsCancellationExactly48HoursBeforeCheckIn(): void
    {
        // Arrange
        $policy = new CancellationPolicy();
        $now = new DateTimeImmutable('2027-01-10T13:00:00+00:00');
        $checkIn = new DateTimeImmutable('2027-01-12T13:00:00+00:00');

        // Act
        $allowed = $policy->allows($now, $checkIn);

        // Assert
        self::assertTrue($allowed);
    }

    // 49h
    public function testAllowsCancellation49HoursBeforeCheckIn(): void
    {
        $policy = new CancellationPolicy();
        $now = new DateTimeImmutable('2027-01-10T12:00:00+00:00');
        $checkIn = new DateTimeImmutable('2027-01-12T13:00:00+00:00');

        $allowed = $policy->allows($now, $checkIn);

        self::assertTrue($allowed);
    }

    public function testRejectsCancellationOneSecondAfterDeadline(): void
    {
        $policy = new CancellationPolicy();
        $now = new DateTimeImmutable('2027-01-10T13:00:01+00:00');
        $checkIn = new DateTimeImmutable('2027-01-12T13:00:00+00:00');

        self::assertFalse($policy->allows($now, $checkIn));
    }

    // after checkIn
    public function testRejectsCancellationAfterCheckIn(): void
    {
        $policy = new CancellationPolicy();
        $now = new DateTimeImmutable('2027-01-12T13:05:01+00:00');
        $checkIn = new DateTimeImmutable('2027-01-12T13:00:00+00:00');

        self::assertFalse($policy->allows($now, $checkIn));
    }

    // Belgrade summer time:
    public function testRejectsCancellationAcrossSpringDstTransition(): void
    {
        $policy = new CancellationPolicy();
        $timezone = new DateTimeZone('Europe/Belgrade');

        $now = new DateTimeImmutable(
            '2027-03-27 14:00:00',
            $timezone
        );

        $checkIn = new DateTimeImmutable(
            '2027-03-29 14:00:00',
            $timezone
        );

        self::assertFalse($policy->allows($now, $checkIn));
    }

    public function testRejectsCancellation72HoursAfterCheckIn(): void
    {
        $policy = new CancellationPolicy();
        $now = new DateTimeImmutable('2027-01-15T13:00:00+00:00');
        $checkIn = new DateTimeImmutable('2027-01-12T13:00:00+00:00');

        self::assertFalse($policy->allows($now, $checkIn));
    }
}