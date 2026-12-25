<?php

declare(strict_types=1);

namespace App;

use stdClass;

final class GenerateToken
{
    public static function generateTokens(): stdClass
    {
        $tokens = new stdClass;

        $tokens->token = bin2hex(random_bytes(16));

        $tokens->hashed = hash('sha256', $tokens->token);

        $tokens->another = bin2hex(random_bytes(16));

        return $tokens;
    }
}