<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Release
{
    public function __construct(public string $name, public int $number)
    {
    }

    public function compareTo(Release $other): int
    {
        return ($this->number <=> $other->number);
    }
}
