<?php
declare(strict_types=1);
namespace Tests\Support;

use PDO;
use RuntimeException;

final class TestDatabase
{
    public static function connect(): PDO
    {
        $password = getenv('TEST_DB_PASSWORD');
        if ($password === false || $password === '') {
            throw new RuntimeException('Set TEST_DB_PASSWORD for the local test database.');
        }
        $pdo = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=php_testing_test;charset=utf8mb4',
            'php_testing_runner',
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_PERSISTENT => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]
        );
        if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== 'php_testing_test') {
            throw new RuntimeException('Refusing to write outside the test database.');
        }
        $pdo->exec("SET SESSION time_zone = '+00:00'");
        return $pdo;
    }
}