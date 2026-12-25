<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;

final class EmailVerificationTokenValidator
{

    public function __construct(
        private TokenExpiry $tokenExpiry
    ) {}

    public function isValid(
        string $token,
        string $storedHash,
        DateTimeImmutable $expiresAt 
    ): bool
    {
        $tokenHash = hash('sha256', $token);
        $hasMatches = hash_equals($storedHash, $tokenHash);

        $expired = $this->tokenExpiry->isExpired($expiresAt);

        return $hasMatches && !$expired;
    }
}