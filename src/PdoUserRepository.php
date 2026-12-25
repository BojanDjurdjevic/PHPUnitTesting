<?php

declare(strict_types=1);

namespace App;

use PDO;

final class PdoUserRepository
{
    public function __construct(private PDO $pdo) {}

    public function create(string $email, string $name): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO testing_users (email, name) VALUES (?, ?)');
        $stmt->execute([$email, $name]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, name FROM testing_users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        return ['id' => (int) $row['id'], 'email' => $row['email'], 'name' => $row['name']]; 
    }
}