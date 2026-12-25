<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\EmailVerificationTokenValidator;
use App\TokenExpiry;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FrozenClock;

final class EmailVerificationTokenValidatorProviderTest extends TestCase
{
    private string $token;
    private string $storedHash;
    private string $anotherToken;

    private DateTimeImmutable $now;

    private EmailVerificationTokenValidator $validator;

    #[Override]
    protected function setUp(): void
    {
        $this->token = 'test-verification-token';
        $this->storedHash = hash('sha256', $this->token);
        $this->anotherToken = 'different-verification-token';

        $this->now = new DateTimeImmutable(
            '2027-01-15T10:00:00+00:00'
        );

        $clock = new FrozenClock($this->now);

        $tokenExpiry = new TokenExpiry($clock);

        $this->validator = new EmailVerificationTokenValidator(
            $tokenExpiry
        );
    }

    #[DataProvider('tokenCases')]
    public function testValidatesEmailVerificationToken(
        bool $tokenMatches,
        string $expiryModifier,
        bool $expected
    ): void {
        // Arrange
        $token = $tokenMatches ? $this->token : $this->anotherToken;

        $expiresAt = $this->now->modify($expiryModifier);

        // Act
        $actual = $this->validator->isValid(
            $token,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertSame($expected, $actual);
    }

    public static function tokenCases(): iterable
    {
        yield 'matching token one hour before expiration' => [
            true, '+1 hour', true
        ];

        yield 'wrong token one hour before expiration' => [
            false, '+1 hour', false
        ];

        yield 'matching token one second after expiration' => [
            true, '-1 second', false
        ];

        yield 'matching token exactly at expiration' => [
            true, '+0 seconds', false
        ];

        yield 'matching token one second before expiration' => [
            true, '+1 second', true
        ];

        yield 'wrong token one hour after expiration' => [
            false, '-1 hour', false
        ];
    }

}