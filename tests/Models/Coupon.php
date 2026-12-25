<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Coupon
{
    public function __construct(private string $code)
    {
    }

    public function equals(Coupon $other): bool
    {
        return strtoupper($this->code) === strtoupper($other->code);
    }
}
