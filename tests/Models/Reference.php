<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use DateTimeInterface;

final class Reference
{
    public function __construct(public int|string|DateTimeInterface $value)
    {
    }
}
