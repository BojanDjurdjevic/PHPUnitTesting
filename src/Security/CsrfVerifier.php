<?php
declare(strict_types=1);
namespace App\Security;

final class CsrfVerifier
{
    public function isValid(string $expected, ?string $submitted): bool
    {
        return $expected !== ''
            && $submitted !== null
            && hash_equals($expected, $submitted);
    }
}