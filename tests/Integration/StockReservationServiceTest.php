<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\StockReservationService;
use DomainException;
use Override;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

final class StockReservationServiceTest extends TestCase
{
    private ?PDO $pdo = null;
    private ?string $stockId = null;
    private StockReservationService $service;

    #[Override]
    public function setUp(): void
    {
        $this->pdo = TestDatabase::connect();

        $id = bin2hex(random_bytes(16));

        $this->pdo->prepare('INSERT INTO testing_stock (id, available) VALUES (?, 1)')->execute([$id]);

        $this->stockId = $id;

        $this->service = new StockReservationService($this->pdo);
    }

    #[Override]
    protected function tearDown(): void
    {
        if ($this->pdo === null) return;

        if ($this->pdo->inTransaction()) $this->pdo->rollBack();

        if ($this->stockId !== null) {
            $this->pdo->prepare('DELETE FROM testing_orders WHERE stock_id = ?')->execute([$this->stockId]);

            $this->pdo->prepare('DELETE FROM testing_stock WHERE id = ?')->execute([$this->stockId]);
        }
    }

    private function available(PDO $pdo): int 
    {
        $stmt = $pdo->prepare('SELECT available FROM testing_stock WHERE id = ?');

        $stmt->execute([$this->stockId]);

        $value = $stmt->fetchColumn();

        self::assertNotFalse($value);

        return (int) $value;
    } 

    public function orderCount(PDO $pdo): int 
    {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM testing_orders WHERE stock_id = ?');

        $stmt->execute([$this->stockId]);

        return (int) $stmt->fetchColumn();
    }

    public function testCommitsStockAndOrderTogether(): void
    {
        $this->service->reserve($this->stockId, bin2hex(random_bytes(16)));

        $observer = TestDatabase::connect();

        self::assertSame(0, $this->available($observer));

        self::assertSame(1, $this->orderCount($observer));

        self::assertFalse($this->pdo->inTransaction());
    }

    public function testRejectsSecondReservationWhenStockIsExhausted(): void
    {
        $this->service->reserve($this->stockId, bin2hex(random_bytes(16)));

        try {
            $this->service->reserve($this->stockId, bin2hex(random_bytes(16)));

            self::fail('Expected unavailable stock.');
        } catch (DomainException $e) {
            self::assertSame('No available stock.', $e->getMessage());
        }
        self::assertSame(0, $this->available($this->pdo));
        self::assertSame(1, $this->orderCount($this->pdo));
        self::assertFalse($this->pdo->inTransaction());
    }

    public function testRollsBackStockWhenOrderInsertFails(): void
    {
        $key = bin2hex(random_bytes(16));

        // Namerni konflikt i to bez smanjenja dostupnosti
        $this->pdo->prepare('INSERT INTO testing_orders (order_key, stock_id) VALUES (?, ?)')->execute([$key, $this->stockId]);

        try {
            $this->service->reserve($this->stockId, $key);

            self::fail('Expected duplicated order key.');
        } catch (PDOException $e) {
            self::assertSame('23000', (string) $e->getCode());
            self::assertSame(1062, (int) ($e->errorInfo[1] ?? 0));
        }

        $observer = TestDatabase::connect();
        self::assertSame(1, $this->available($observer));
        self::assertSame(1, $this->orderCount($observer));
        self::assertFalse($this->pdo->inTransaction());
    }
}