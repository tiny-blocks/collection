<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming\Slicing;

final readonly class Window
{
    public function __construct(private int $end, private int $offset)
    {
    }

    public function collect(iterable $elements): array
    {
        $position = 0;
        $collected = [];

        foreach ($elements as $key => $value) {
            if ($position++ >= $this->offset) {
                $collected[$key] = $value;
            }

            if ($position >= $this->end) {
                break;
            }
        }

        return $collected;
    }
}
