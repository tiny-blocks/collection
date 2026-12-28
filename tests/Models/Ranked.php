<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

trait Ranked
{
    public function __construct(public readonly string $name, public readonly int $points)
    {
    }

    public function compareTo(self $other): int
    {
        return ($this->points <=> $other->points);
    }
}
