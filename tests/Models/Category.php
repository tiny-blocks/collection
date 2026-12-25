<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collectible;

final class Category
{
    public ?Category $parent = null;

    /**
     * @var Collectible<Category>|array<int, Category>
     */
    public Collectible|array $children = [];

    public function __construct(public string $name)
    {
    }
}
