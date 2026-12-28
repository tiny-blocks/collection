<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Replaying;

use Generator;

final class GeneratorBuffer
{
    private array $keys = [];

    private array $values = [];

    private function __construct(private readonly Generator $generator)
    {
    }

    public static function over(Generator $generator): GeneratorBuffer
    {
        return new GeneratorBuffer(generator: $generator);
    }

    public function keyAt(int $position): mixed
    {
        return $this->keys[$position];
    }

    public function outcome(): mixed
    {
        return $this->generator->getReturn();
    }

    public function reaches(int $position): bool
    {
        $isUnread = $position === count($this->values);

        if ($isUnread && $position > 0) {
            $this->generator->next();
        }

        if ($isUnread && $this->generator->valid()) {
            $this->keys[] = $this->generator->key();
            $this->values[] = $this->generator->current();
        }

        return $position < count($this->values);
    }

    public function valueAt(int $position): mixed
    {
        return $this->values[$position];
    }

    public function elements(int $start): BufferedElements
    {
        return new BufferedElements(start: $start, buffer: $this);
    }
}
