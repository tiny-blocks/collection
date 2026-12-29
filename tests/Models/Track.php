<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use ArrayObject;
use TinyBlocks\Collection\Collection;

final class Track
{
    private(set) array $seen = [];

    public function __construct(private readonly string $use, private readonly ArrayObject $album)
    {
    }

    public function __wakeup(): void
    {
        foreach ($this->album as $tracks) {
            $used = match (true) {
                !$tracks instanceof Collection => Collection::createFromEmpty(),
                $this->use === 'add'           => $tracks->add('encore'),
                $this->use === 'merge'         => Collection::createFromEmpty()->merge(other: $tracks),
                default                        => $tracks
            };

            $this->seen = array_filter($used->elements(), is_string(...));
        }
    }
}
