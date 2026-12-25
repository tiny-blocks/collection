<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

enum Shade: string
{
    case DARK = 'dark';
    case NIGHT = 'night';

    public function equals(mixed $other): bool
    {
        return $other instanceof Shade;
    }
}
