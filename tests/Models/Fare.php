<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Fare
{
    public function __construct(public int $cents, public string $currency)
    {
    }

    public function compareTo(Fare $other): int
    {
        if ($this->currency !== $other->currency) {
            throw new CurrencyMismatch();
        }

        return ($this->cents <=> $other->cents);
    }
}
