<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Reading
{
    public function __construct(public ?float $celsius)
    {
    }
}
