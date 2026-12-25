<?php
declare(strict_types=1);
namespace App\Http;

final class MethodGuard
{
    public function handle(string $method): Response
    {
        if ($method !== 'POST') {
            return new Response(405, ['Allow' => 'POST'], 'Method Not Allowed');
        }
        return new Response(200, ['Content-Type' => 'text/plain'], 'OK');
    }
}