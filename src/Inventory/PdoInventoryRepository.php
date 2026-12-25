<?php

declare(strict_types=1);

namespace App\Inventory;

use PDO;

final class PdoInventoryRepository
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function addDay(
        string $roomKey,
        string $date,
        int $availableUnits,
        bool $isClosed = false
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO testing_inventory_days
                (room_key, stay_date, available_units, is_closed)
             VALUES
                (:room_key, :stay_date, :available_units, :is_closed)'
        );

        $statement->execute([
            'room_key' => $roomKey,
            'stay_date' => $date,
            'available_units' => $availableUnits,
            'is_closed' => (int) $isClosed,
        ]);
    }

    public function findDay(
        string $roomKey,
        string $date
    ): ?array {
        $statement = $this->pdo->prepare(
            'SELECT room_key, stay_date, available_units, is_closed
             FROM testing_inventory_days
             WHERE room_key = :room_key
               AND stay_date = :stay_date'
        );

        $statement->execute([
            'room_key' => $roomKey,
            'stay_date' => $date,
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return self::mapDay($row);
    }

    public function findBookableDays(
        string $roomKey,
        string $from,
        string $until
    ): array {
        $statement = $this->pdo->prepare(
            'SELECT room_key, stay_date, available_units, is_closed
             FROM testing_inventory_days
             WHERE room_key = :room_key
               AND stay_date >= :date_from
               AND stay_date < :date_until
               AND available_units > 0
               AND is_closed = 0
             ORDER BY stay_date ASC'
        );

        $statement->execute([
            'room_key' => $roomKey,
            'date_from' => $from,
            'date_until' => $until,
        ]);

        $days = [];

        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $days[] = self::mapDay($row);
        }

        return $days;
    }

    public function decrementAvailable(
        string $roomKey,
        string $date
    ): bool {
        $statement = $this->pdo->prepare(
            'UPDATE testing_inventory_days
             SET available_units = available_units - 1
             WHERE room_key = :room_key
               AND stay_date = :stay_date
               AND available_units > 0
               AND is_closed = 0'
        );

        $statement->execute([
            'room_key' => $roomKey,
            'stay_date' => $date,
        ]);

        return $statement->rowCount() === 1;
    }

    private static function mapDay(array $row): array
    {
        return [
            'room_key' => (string) $row['room_key'],
            'stay_date' => (string) $row['stay_date'],
            'available_units' => (int) $row['available_units'],
            'is_closed' => (bool) $row['is_closed'],
        ];
    }
}