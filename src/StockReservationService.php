<?php

declare(strict_types=1);

namespace App;

use DomainException;
use LogicException;
use PDO;
use Throwable;

final class StockReservationService
{
    public function __construct(private PDO $pdo) {}

    public function reserve(string $stockId, string $orderKey): void 
    {
        if ($this->pdo->inTransaction()) {
            throw new LogicException('Service reqires its own transaction.');
        }

        $this->pdo->beginTransaction();

        try {
            $update = $this->pdo->prepare(
                'UPDATE testing_stock SET available = available - 1
                WHERE id = ? AND available > 0'
            );

            $update->execute([$stockId]);

            if($update->rowCount() !== 1) {
                throw new DomainException('No available stock.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO testing_orders (order_key, stock_id) VALUES (?, ?)'
            );

            $insert->execute([$orderKey, $stockId]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}