<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Shelf
{
    public function __construct(public int $number)
    {
    }

    public static function compareTo(Shelf $other): int
    {
        return -$other->number;
    }
}
