<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @implements Operation<int|string, mixed>
 */
final readonly class KeyInto implements Operation
{
    private function __construct(private GroupInto $groups)
    {
    }

    public static function by(Closure $classifier): KeyInto
    {
        return new KeyInto(groups: GroupInto::by(classifier: $classifier));
    }

    public function apply(iterable $elements): Generator
    {
        yield from $this->collect(elements: $elements);
    }

    public function collect(iterable $elements): array
    {
        return array_map(array_last(...), $this->groups->collect(elements: $elements));
    }
}
