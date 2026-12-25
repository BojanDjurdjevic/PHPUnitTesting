<?php
declare(strict_types=1);
namespace Tests\Unit\Security;

use App\Security\PasswordVerifier;
use PHPUnit\Framework\TestCase;

final class PasswordVerifierTest extends TestCase
{
    public function testAcceptsOnlyCorrectPassword(): void
    {
        $hash = password_hash('example-test-password', PASSWORD_DEFAULT);
        $verifier = new PasswordVerifier();
        self::assertTrue($verifier->matches('example-test-password', $hash));
        self::assertFalse($verifier->matches('wrong-password', $hash));
    }
}