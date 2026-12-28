<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

final readonly class Grade
{
    public function __construct(public string $letter, public int $points)
    {
    }

    public function compareTo(Grade $other): string
    {
        $template = '%s to %s';

        return sprintf($template, $this->letter, $other->letter);
    }
}
