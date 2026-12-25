<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\BookingPeriod;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BookingPeriodTest extends TestCase
{
    private function at(string $date): DateTimeImmutable
    {
        $timezone = new DateTimeZone('UTC');
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $timezone);

        if($parsed === false) {
            throw new LogicException(sprintf('Invalid calendar date: "%s"', $date));
        }

        return $parsed;
    }

    private function period(string $in, string $out): BookingPeriod
    {
        return new BookingPeriod($this->at($in), $this->at($out));
    }

    #[DataProvider('checkOutEarlierCases')]
    public function testRejectsInvalidPeriods(string $checkIn, string $checkOut): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Check-out must be after check-in.');

        $this->period($checkIn, $checkOut);
    }

    public static function checkOutEarlierCases(): iterable
    {
        yield 'Out obvious earlier than In' => ['2027-01-20', '2027-01-17'];
        yield 'Out equals as In' => ['2027-01-20', '2027-01-20'];
        yield 'Out bit earlier than In' => ['2027-01-20', '2027-01-19'];
    }

    public function testAcceptsInEarlierThanOut(): void
    {
        $this->expectNotToPerformAssertions();
        $this->period('2027-01-20', '2027-01-21');
    }

    #[DataProvider('nightCases')]
    public function testCountsNights(string $checkIn, string $checkOut, int $expected): void
    {
        self::assertSame($expected, $this->period($checkIn, $checkOut)->nights());
    }

    public static function nightCases(): iterable
    {
        yield 'one night' => ['2027-01-20', '2027-01-21', 1];
        yield 'more nights' => ['2027-01-20', '2027-01-25', 5];
        yield 'normal year check nights' => ['2027-02-28', '2027-03-01', 1];
        yield 'leap year check nights' => ['2028-02-28', '2028-03-01', 2];
        yield 'different years' => ['2026-12-30', '2027-01-02', 3];
        yield 'more than 30 days' => ['2027-01-20', '2027-03-01', 40];
    }

    #[DataProvider('overlapCases')]
    public function testOverlaps(string $aIn, string $aOut, string $bIn, string $bOut, bool $expected): void
    {
        $a = $this->period($aIn, $aOut);
        $b = $this->period($bIn, $bOut);

        self::assertSame($expected, $a->overlaps($b));
        self::assertSame($expected, $b->overlaps($a));
    }

    public static function overlapCases(): iterable
    {
        yield 'disjoint: A check-out far from B check-in' => ['2027-01-20', '2027-01-25', '2027-01-30', '2027-02-07', false];
        yield 'disjoint: A check-out 1 day before B check-in' => ['2027-01-20', '2027-01-25', '2027-01-26', '2027-02-01', false];
        yield 'touching' => ['2027-01-20', '2027-01-25', '2027-01-25', '2027-02-01', false];
        yield 'overlap of exactly one night' => ['2027-01-20', '2027-01-25', '2027-01-24', '2027-02-01', true];
        yield 'overlap of several nights' => ['2027-01-20', '2027-01-25', '2027-01-22', '2027-02-01', true];
        yield 'contained: B inside A' => ['2027-01-20', '2027-01-30', '2027-01-23', '2027-01-26', true];
        yield 'identical periods A - B' => ['2027-01-20', '2027-01-25', '2027-01-20', '2027-01-25', true];
    }
}