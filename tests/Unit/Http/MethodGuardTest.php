<?php
declare(strict_types=1);
namespace Tests\Unit\Http;

use App\Http\MethodGuard;
use PHPUnit\Framework\TestCase;

final class MethodGuardTest extends TestCase
{
    public function testRejectsGetAndAdvertisesAllowedMethod(): void
    {
        $response = (new MethodGuard())->handle('GET');
        self::assertSame(405, $response->status);
        self::assertSame('POST', $response->headers['Allow']);
        self::assertSame('Method Not Allowed', $response->body);
    }

    public function testAcceptsPost(): void
    {
        $response = (new MethodGuard())->handle('POST');
        self::assertSame(200, $response->status);
        self::assertSame('OK', $response->body);
    }
}