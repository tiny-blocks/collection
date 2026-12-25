<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

final readonly class SoughtValue implements Sought
{
    public function __construct(private mixed $value)
    {
    }

    public function matches(mixed $candidate): bool
    {
        return $candidate === $this->value;
    }
}
