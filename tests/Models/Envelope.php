<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Envelope
{
    public function __construct(public SealedLabel $label, public int $number)
    {
    }
}
