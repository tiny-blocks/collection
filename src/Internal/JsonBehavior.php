<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

trait JsonBehavior
{
    public function jsonSerialize(): mixed
    {
        return $this->elements();
    }
}
