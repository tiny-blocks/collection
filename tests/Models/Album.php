<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collection;

/**
 * @extends Collection<string>
 */
final class Album extends Collection
{
    private(set) string $title = '';
    private(set) bool $isAwake = false;

    public function titled(string $title): Album
    {
        $album = clone $this;
        $album->title = $title;

        return $album;
    }

    public function __wakeup(): void
    {
        $this->isAwake = true;
    }
}
