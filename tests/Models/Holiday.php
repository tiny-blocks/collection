<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use DateTimeImmutable;

final class Holiday extends DateTimeImmutable
{
    public function format(string $format): string
    {
        $template = 'Holiday on %s';

        return sprintf($template, parent::format($format));
    }
}
