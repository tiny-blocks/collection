<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class SealedLabel
{
    public function equals(SealedLabel $other): bool
    {
        throw new LabelIsSealed();
    }

    public function __toString(): string
    {
        throw new LabelIsSealed();
    }
}
