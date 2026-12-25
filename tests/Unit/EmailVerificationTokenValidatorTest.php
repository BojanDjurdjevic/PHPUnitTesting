<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\EmailVerificationTokenValidator;
use App\TokenExpiry;
use DateTimeImmutable;
use Override;
use PHPUnit\Framework\TestCase;
use Tests\Support\FrozenClock;

final class EmailVerificationTokenValidatorTest extends TestCase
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

    public function testAcceptsValidTokenOneHourBeforeExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T11:00:00+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->token,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertTrue($valid);
    }

    public function testRejectsInvalidTokenOneHourBeforeExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T11:00:00+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->anotherToken,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertFalse($valid);
    }

    public function testRejectsValidTokenOneSecondAfterExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T09:59:59+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->token,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertFalse($valid);
    }

    public function testRejectsValidTokenExactlyAtExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T10:00:00+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->token,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertFalse($valid);
    }

    public function testAcceptsValidTokenOneSecondBeforeExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T10:00:01+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->token,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertTrue($valid);
    }

    public function testRejectsInvalidTokenOneHourAfterExpiration(): void
    {
        // Arrange
        $expiresAt = new DateTimeImmutable(
            '2027-01-15T09:00:00+00:00'
        );

        // Act
        $valid = $this->validator->isValid(
            $this->anotherToken,
            $this->storedHash,
            $expiresAt
        );

        // Assert
        self::assertFalse($valid);
    }
}