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

use function PHPUnit\Framework\assertSame;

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

    // findDay()

    public function testFindsRecordAndReturnsRightTypes(): void
    {
        $date = '2027-01-20';

        $this->addRow($this->roomKey, $date, 6, true);

        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => $date, 
            'available_units' => 6, 
            'is_closed' => true],
            $this->inventory->findDay($this->roomKey, $date)
        );
    }

    public function testFindsRequestedRecordAmongSeveral(): void
    {
        $this->addRow($this->roomKey, '2027-01-20', 3, false);
        $this->addRow($this->roomKey, '2027-01-19', 6, false);
        $this->addRow($this->newKey(), '2027-01-20', 9, false);

        $row = $this->inventory->findDay($this->roomKey, '2027-01-20');

        self::assertSame([
            'room_key' => $this->roomKey,
            'stay_date' => '2027-01-20', 
            'available_units' => 3, 
            'is_closed' => false],
            $row    
        );
    }

    #[DataProvider('soldOutAndClosedCases')]
    public function testFindsClosedOrSoldOut(string $date, int $units, bool $isClosed): void
    {
        $this->addRow($this->roomKey, $date, $units, $isClosed);

        self::assertSame(
            [
                'room_key' => $this->roomKey, 
                'stay_date' => $date, 
                'available_units' => $units, 
                'is_closed' => $isClosed
            ],
            $this->inventory->findDay($this->roomKey, $date)
        );
    }

    public static function soldOutAndClosedCases(): iterable
    {
        yield 'sold out' => ['2027-01-20', 0, false];
        yield 'closed' => ['2027-01-30', 6, true];
        yield 'closed and sold out' => ['2027-02-15', 0, true];
    }

    public function testReturnsNullOnNonExistingDate(): void
    {
        $this->addRow($this->roomKey, '2027-01-30', 6, false);

        self::assertSame(null, $this->inventory->findDay($this->roomKey, '2027-01-31'));
    }

    public function testReturnsNullOnNonExistingKey(): void
    {
        $this->addRow($this->roomKey, '2027-01-30', 6, false);

        self::assertSame(null, $this->inventory->findDay($this->newKey(), '2027-01-30'));
    }

    // findBookableDays()

    public function testReturnsOnlyBookableDaysInAscendingOrder(): void
    {
        $this->addRow($this->roomKey, '2027-01-29', 5, false);
        $this->addRow($this->roomKey, '2027-01-20', 1, false);
        $this->addRow($this->roomKey, '2027-01-22', 3, false);

        $this->addRow($this->roomKey, '2027-01-19', 6, false);
        $this->addRow($this->roomKey, '2027-01-24', 3, true);
        $this->addRow($this->roomKey, '2027-01-25', 0, false);
        $this->addRow($this->roomKey, '2027-01-30', 3, false);

        $this->addRow($this->newKey(), '2027-01-23', 3, false);

        $result = $this->inventory->findBookableDays($this->roomKey, '2027-01-20', '2027-01-30');

        self::assertSame([
            [
                'room_key' => $this->roomKey, 
                'stay_date' => '2027-01-20', 
                'available_units' => 1, 
                'is_closed' => false
            ],
            [
                'room_key' => $this->roomKey, 
                'stay_date' => '2027-01-22', 
                'available_units' => 3, 
                'is_closed' => false
            ],
            [
                'room_key' => $this->roomKey, 
                'stay_date' => '2027-01-29', 
                'available_units' => 5, 
                'is_closed' => false
            ],
        ], $result);
    } 

    public function testReturnsEmptyArrayWhenNoBookableDays(): void
    {
        $this->addRow($this->roomKey, '2027-01-19', 6, false);
        $this->addRow($this->roomKey, '2027-01-24', 3, true);
        $this->addRow($this->roomKey, '2027-01-25', 0, false);
        $this->addRow($this->roomKey, '2027-01-30', 3, false);

        $this->addRow($this->newKey(), '2027-01-23', 3, false);

        self::assertSame([], $this->inventory->findBookableDays($this->roomKey, '2027-01-20', '2027-01-30'));
    }

    // decrementAvailability()

        /**
         * room_key = room_key
         * stay_date = stay_date
         * available_units 1+
         * is_closed = 0
         * 
         * key          |   date            |       units        |        closed     |       return
         * ------------------------------------------------------------------------------------------------
         * same         |       same        |       3            |       false       |       true - units: 2
         * same         |       same        |       1            |       false       |       true - units: 0
         * sameAsAbove  |       sameAsAbove |       0 - repeted  |       false       |       false - units: 0
         * same         |       same        |       0            |       false       |       false - units: 0
         * same         |       same        |       6            |       true        |       false - units: 6
         * same         |       same        |       null         |       null        |       false - null
         * other        |       same        |       8            |       false       |       netaknuti
         * same         |       otehr       |       9            |       false       |       netaknuti
         */
    

    #[DataProvider('availableStatusCases')]
    public function testChangesOnlyOpenAvailableDayAndLeavesOthersUntouched(
        int $units, 
        bool $closed, 
        bool $expectedReturn, 
        int $expectedUnits
    ): void
    {
        $otherKey = $this->newKey();
        $this->addRow($otherKey, '2027-01-20', 8, false);
        $this->addRow($this->roomKey, '2027-01-21', 9, false);

        $this->addRow($this->roomKey, '2027-01-20', $units, $closed);
        
        $actual = $this->inventory->decrementAvailable($this->roomKey, '2027-01-20');

        self::assertSame($expectedReturn, $actual);
        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => $expectedUnits, 
            'is_closed' => (int) $closed
        ], $this->readRow($this->roomKey, '2027-01-20'));
        self::assertSame([
            'room_key' => $otherKey, 
            'stay_date' => '2027-01-20', 
            'available_units' => 8, 
            'is_closed' => 0
        ], $this->readRow($otherKey, '2027-01-20'));
        self::assertSame([
            'room_key' => $this->roomKey, 
            'stay_date' => '2027-01-21', 
            'available_units' => 9, 
            'is_closed' => 0
        ], $this->readRow($this->roomKey, '2027-01-21'));
    }

    public static function availableStatusCases(): iterable
    {
        yield 'opened 3 units' => [3, false, true, 2];
        yield 'opened 1 unit' => [1, false, true, 0];
        yield 'opened 0 units' => [0, false, false, 0];
        yield 'opened 6 units' => [6, true, false, 6];
    }
}