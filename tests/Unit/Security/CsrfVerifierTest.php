<?php
declare(strict_types=1);
namespace Tests\Unit\Security;

use App\Security\CsrfVerifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CsrfVerifierTest extends TestCase
{
    #[DataProvider('cases')]
    public function testChecksToken(string $expected, ?string $submitted, bool $valid): void
    {
        self::assertSame($valid, (new CsrfVerifier())->isValid($expected, $submitted));
    }

    public static function cases(): iterable
    {
        yield 'correct' => ['test-token', 'test-token', true];
        yield 'wrong' => ['test-token', 'wrong', false];
        yield 'missing' => ['test-token', null, false];
        yield 'both empty' => ['', '', false];
    }
}