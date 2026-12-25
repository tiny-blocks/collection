<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Sku
{
    public function __construct(private string $code)
    {
    }

    public function equals(string|Sku $other): bool
    {
        return $other instanceof Sku && strtoupper($this->code) === strtoupper($other->code);
    }

    public function hashCode(): string
    {
        return strtoupper($this->code);
    }
}
