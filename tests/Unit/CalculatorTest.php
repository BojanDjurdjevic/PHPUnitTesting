<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Calculator;
use PHPUnit\Framework\TestCase;

final class CalculatorTest extends TestCase
{
    public function testAddsTwoNumbers(): void
    {
        $calculator = new Calculator();
        $result = $calculator->add(2,3);
        self::assertSame(5, $result);
    }

    public function testAddsNegativeNumber(): void
    {
        $calculator = new Calculator();
        $result = $calculator->add(-5, 3);
        self::assertSame(-2, $result);
    }

    public function testAddsZero(): void
    {
        $calculator = new Calculator();
        $result = $calculator->add(5, 0);
        self::assertSame(5, $result);
    }
}