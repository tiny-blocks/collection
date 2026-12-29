<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collection;

/**
 * @extends Collection<string>
 */
final class Playlist extends Collection
{
    public array $source = ['its own source'];

    public array $stages = ['its own stages'];

    public function read(): string
    {
        return 'its own read';
    }

    public function mergeable(): string
    {
        return 'its own mergeable';
    }

    public function followedBy(): string
    {
        return 'its own followedBy';
    }
}
