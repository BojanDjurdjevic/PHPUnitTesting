<?php
declare(strict_types=1);
namespace App\Security;

final class PasswordVerifier
{
    public function matches(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}