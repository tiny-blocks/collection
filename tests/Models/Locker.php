<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Locker
{
    public function __construct(private int $number)
    {
    }

    public function equals(string $label): bool
    {
        $template = 'L%d';

        return sprintf($template, $this->number) === $label;
    }
}
