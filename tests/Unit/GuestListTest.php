<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\GuestList;
use Override;
use PHPUnit\Framework\TestCase;

final class GuestListTest extends TestCase
{
    private GuestList $guests;

    #[Override]
    protected function setUp(): void
    {
        $this->guests = new GuestList();
    }

    public function testStartsEmpty(): void
    {
        self::assertSame([], $this->guests->all());
    }

    public function testAddsGuest(): void
    {
        $this->guests->add('Ana');
        self::assertSame(['Ana'], $this->guests->all());
    }

    public function testPreservesInsertionOrder(): void
    {
        $this->guests->add('Marko');
        $this->guests->add('Ana');
        self::assertSame(['Marko', 'Ana'], $this->guests->all());
    }

    public function testAllowsDuplicatedGuestName(): void
    {
        $this->guests->add('Bojan');
        $this->guests->add('Matteo');
        $this->guests->add('Bojan');
        self::assertSame(['Bojan', 'Matteo', 'Bojan'], $this->guests->all());
    }
}