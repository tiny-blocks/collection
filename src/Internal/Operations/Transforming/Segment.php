<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Exceptions\NegativeSliceOffset;
use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Transforming\Slicing\DropLast;
use TinyBlocks\Collection\Internal\Operations\Transforming\Slicing\SkipFirst;
use TinyBlocks\Collection\Internal\Operations\Transforming\Slicing\TakeFirst;

use function is_array;

/**
 * @implements Bulk<int|string, mixed>
 */
final readonly class Segment implements Bulk
{
    private const int UNLIMITED = -1;

    private function __construct(private int $length, private int $offset)
    {
    }

    public static function from(int $length, int $offset): Segment
    {
        if ($offset < 0) {
            $template = 'A slice starts at a zero-based offset, got %d.';

            throw new NegativeSliceOffset(message: sprintf($template, $offset));
        }

        return new Segment(length: $length, offset: $offset);
    }

    public function apply(iterable $elements): Generator
    {
        $remaining = empty($this->offset)
            ? $elements
            : new SkipFirst(count: $this->offset)->apply(elements: $elements);

        yield from match ($this->length) {
            0                  => [],
            self::UNLIMITED    => $remaining,
            abs($this->length) => new TakeFirst(count: $this->length)->apply(elements: $remaining),
            default            => new DropLast(count: -max(-PHP_INT_MAX, $this->length))->apply(elements: $remaining)
        };
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @return array<int|string, mixed>
     */
    private function window(iterable $elements): array
    {
        $end = ($this->offset + $this->length);
        $position = 0;
        $collected = [];

        foreach ($elements as $key => $value) {
            if ($position++ >= $this->offset) {
                $collected[$key] = $value;
            }

            if ($position >= $end) {
                break;
            }
        }

        return $collected;
    }

    public function collect(iterable $elements): array
    {
        $length = $this->length === self::UNLIMITED ? null : $this->length;

        return is_array($elements)
            ? array_slice($elements, $this->offset, $length, true)
            : $this->collectStreamed(elements: $elements);
    }

    /**
     * @param iterable<int|string, mixed> $elements
     * @return array<int|string, mixed>
     */
    private function collectStreamed(iterable $elements): array
    {
        return $this->length > 0
            ? $this->window(elements: $elements)
            : iterator_to_array($this->apply(elements: $elements));
    }
}
