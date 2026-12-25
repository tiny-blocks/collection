<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collectible;
use TinyBlocks\Collection\Collection;

/**
 * @extends Collection<string>
 */
final class Labels extends Collection
{
    public function equals(Collectible $other): bool
    {
        return strtoupper($this->joinToString(separator: ',')) === strtoupper($other->joinToString(separator: ','));
    }
}
