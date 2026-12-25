<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\BookingPrice;
use InvalidArgumentException;
use OverflowException;
use PHPUnit\Framework\TestCase;

final class BookingPriceTest extends TestCase
{
    public function testCalculateExactTotal(): void
    {
        self::assertSame(22500, (new BookingPrice())->total(7500, 3));
    }

    public function testRejectZeroNights(): void
    {
        $price = new BookingPrice();
        $this->expectException(InvalidArgumentException::class);
        
        $price->total(7500, 0);
    }

    public function testRejectsIntegerOverFlow(): void
    {
        $price = new BookingPrice();
        $this->expectException(OverflowException::class);
        $price->total(PHP_INT_MAX, 2);
    }

    public function testRejectsZeroPrice(): void
    {
        $price = new BookingPrice();
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Positive price and nights required.');
        $price->total(0, 1);
    }

    public function testAcceptsMinimumValidPrice(): void
    {
        $price = new BookingPrice();

        self::assertSame(1, $price->total(1, 1));
    }

    public function testRejectsNegativePrice(): void
    {
        $price = new BookingPrice();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage(
            'Positive price and nights required.'
        );

        $price->total(-100, 1);
    }

    public function testAcceptsMaximumIntegerForOneNight(): void
    {
        $price = new BookingPrice();

        self::assertSame(
            PHP_INT_MAX,
            $price->total(PHP_INT_MAX, 1)
        );
    }
}