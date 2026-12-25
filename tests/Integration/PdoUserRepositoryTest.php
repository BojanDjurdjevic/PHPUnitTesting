<?php
declare(strict_types=1);
namespace Tests\Integration;

use App\PdoUserRepository;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabase;

final class PdoUserRepositoryTest extends TestCase
{
    private ?PDO $pdo = null;
    private PdoUserRepository $users;
    private string $email;

    protected function setUp(): void
    {
        $this->pdo = TestDatabase::connect();
        $this->pdo->beginTransaction();
        $this->users = new PdoUserRepository($this->pdo);
        $this->email = bin2hex(random_bytes(12)) . '@example.test';
    }

    protected function tearDown(): void
    {
        if ($this->pdo !== null && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        $this->pdo = null;
    }

    public function testCreatesAndFindsUser(): void
    {
        $id = $this->users->create($this->email, 'Ana');
        self::assertGreaterThan(0, $id);
        self::assertSame([
            'id' => $id, 'email' => $this->email, 'name' => 'Ana'
        ], $this->users->findByEmail($this->email));
    }

    public function testReturnsNullForMissingUser(): void
    {
        self::assertNull($this->users->findByEmail($this->email));
    }

    public function testRejectsDuplicateEmail(): void
    {
        $this->users->create($this->email, 'Ana');
        try {
            $this->users->create($this->email, 'Marko');
            self::fail('Expected duplicate key rejection.');
        } catch (PDOException $e) {
            self::assertSame('23000', (string) $e->getCode());
            self::assertSame(1062, (int) ($e->errorInfo[1] ?? 0));
        }
    }
}