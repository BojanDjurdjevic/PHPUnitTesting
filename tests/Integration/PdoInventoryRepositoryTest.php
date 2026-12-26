<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Inventory\PdoInventoryRepository;
use Override;
use PDO;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

final class PdoInventoryRepositoryTest extends TestCase
{
    private ?PDO $pdo = null;
    private PdoInventoryRepository $inventory;
    private string $roomKey;

    #[Override]
    protected function setUp(): void
    {
        $this->pdo = TestDatabase::connect();
        $this->pdo->beginTransaction();
        $this->inventory = new PdoInventoryRepository($this->pdo);
        $this->roomKey = $this->newKey();
    }

    #[Override]
    protected function tearDown(): void
    {
        if ($this->pdo !== null && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        $this->pdo = null;
    }

    private function newKey(): string
    {
        return bin2hex(random_bytes(16));
    }

    private function addRow(string $key, string $date, int $units, bool $isClosed = false): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO testing_inventory_days 
            SET room_key = :key, stay_date = :date, 
            available_units = :units, is_closed = :is_closed'
        );

        $stmt->execute([
            'key' => $key,
            'date' => $date,
            'units' => $units,
            'is_closed' => (int) $isClosed
        ]);
    }

    private function readRow(string $key, string $date): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT room_key, stay_date, available_units, is_closed
            FROM testing_inventory_days
            WHERE room_key = :key AND stay_date = :date'
        );

        $stmt->execute([
            'key' => $key,
            'date' => $date
        ]);

        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function testAddsNewInventoryDay(): void
    {
        $key = $this->roomKey;
        $date = '2027-01-20';
        $units = 6;
        $this->inventory->addDay($key, $date, $units, false);

        self::assertSame([
            'room_key' => $key, 
            'stay_date' => $date, 
            'available_units' => $units, 
            'is_closed' => 0], 
        $this->readRow($key, $date));
    }

    #[DataProvider('validInsertCases')]
    public function testInsertsValidUnitsAndIsClosed(int $units, bool $isClosed, int $expectedClosed): void
    {
        $this->inventory->addDay($this->roomKey, '2027-01-25', $units, $isClosed);

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-25', 
            'available_units' => $units, 
            'is_closed' => $expectedClosed], 
        $this->readRow($this->roomKey, '2027-01-25'));
    }

    public static function validInsertCases(): iterable
    {
        yield 'zero units' => [0, false, 0];
        yield 'closed date' => [4, true, 1];
    }

    public function testDayIsOpenWhenClosedFlagIsOmitted(): void
    {
        $key = $this->roomKey;
        $date = '2027-01-20';
        $units = 6;
        $this->inventory->addDay($key, $date, $units);

        self::assertSame([
            'room_key' => $key, 
            'stay_date' => $date, 
            'available_units' => $units, 
            'is_closed' => 0], 
        $this->readRow($key, $date));
    }

    public function testRejectsDuplicateInventory(): void
    {
        $this->addRow($this->roomKey, '2027-01-20', 3, false);

        try {
            $this->inventory->addDay($this->roomKey, '2027-01-20', 6, false);
            self::fail('Expected duplicate key rejection.');
        } catch (PDOException $e) {
            self::assertSame('23000', (string) $e->getCode());
            self::assertSame(1062, (int) ($e->errorInfo[1] ?? 0));
        }

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => 3, 
            'is_closed' => 0], 
        $this->readRow($this->roomKey, '2027-01-20'));
    }

    public function testAcceptsSameRoomOtherDate(): void
    {
        $this->addRow($this->roomKey, '2027-01-20', 3, false);

        $this->inventory->addDay($this->roomKey, '2027-01-21', 6, false);

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => 3, 
            'is_closed' => 0], 
        $this->readRow($this->roomKey, '2027-01-20'));

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-21', 
            'available_units' => 6, 
            'is_closed' => 0], 
        $this->readRow($this->roomKey, '2027-01-21'));
    }

    public function testAcceptsOtherRoomSameDate(): void
    {
        $this->addRow($this->roomKey, '2027-01-20', 3, false);

        $otherKey = $this->newKey();

        $this->inventory->addDay($otherKey, '2027-01-20', 6, false);

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => 3, 
            'is_closed' => 0], 
        $this->readRow($this->roomKey, '2027-01-20'));

        self::assertSame([
            'room_key' => $otherKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => 6, 
            'is_closed' => 0], 
        $this->readRow($otherKey, '2027-01-20'));
    }
}