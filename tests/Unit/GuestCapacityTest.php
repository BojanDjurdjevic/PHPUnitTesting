<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\GuestCapacity;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GuestCapacityTest extends TestCase
{
    #[DataProvider('capacityCases')]
    public function testAcceptsOnlyAllowedGuestCount(
        int $guests,
        int $capacity,
        bool $expected
    ): void
    {
        self::assertSame($expected, (new GuestCapacity())->accepts($guests, $capacity));
    }

    public static function capacityCases(): iterable
    {
        yield 'negative' => [-1, 6, false];
        yield 'zero' => [0, 6, false];
        yield 'minimum' => [1, 6, true];
        yield 'middle' => [3, 6, true];
        yield 'maximum' => [6, 6, true];
        yield 'above maximum' => [7, 6, false];
        yield 'single room' => [1, 1, true];
    }

    public function testRejectsInvalidRoomCapacity(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new GuestCapacity())->accepts(1, 0);
    }
}