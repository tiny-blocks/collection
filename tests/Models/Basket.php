<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collectible;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final readonly class Basket implements ValueObject
{
    use ValueObjectBehavior;

    /**
     * @param Collectible<mixed> $contents
     */
    public function __construct(public Collectible $contents)
    {
    }
}
