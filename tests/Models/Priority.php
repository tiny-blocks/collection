<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

enum Priority: string
{
    case LOW = 'postponed';
    case HIGH = 'immediate';
    case NORMAL = 'next';
}
