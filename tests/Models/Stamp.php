<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final class Stamp
{
    private(set) int $comparisons = 0;

    public function __construct(private readonly string $code)
    {
    }

    public function equals(Stamp $other): bool
    {
        $this->comparisons++;
        $other->comparisons++;

        return $this->code === $other->code;
    }

    public function hashCode(): string
    {
        return $this->code;
    }
}
