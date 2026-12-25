<?php
declare(strict_types=1);
namespace App;

final class GuestList
{
    private array $names = [];

    public function add(string $name): void
    {
        $this->names[] = $name;
    }

    public function all(): array
    {
        return $this->names;
    }
}