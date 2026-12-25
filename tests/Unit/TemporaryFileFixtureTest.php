<?php
declare(strict_types=1);
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TemporaryFileFixtureTest extends TestCase
{
    private ?string $path = null;

    protected function setUp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'php-test-');
        if ($path === false) {
            throw new RuntimeException('Could not create test fixture.');
        }
        $this->path = $path;
    }

    protected function tearDown(): void
    {
        if ($this->path !== null && is_file($this->path)) {
            if (!unlink($this->path)) {
                throw new RuntimeException('Could not clean test fixture.');
            }
        }
    }

    public function testWritesAndReadsFixture(): void
    {
        self::assertSame(4, file_put_contents($this->path, 'test'));
        self::assertSame('test', file_get_contents($this->path));
    }
}