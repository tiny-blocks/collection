<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use BackedEnum;
use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;
use UnitEnum;

final readonly class GroupInto implements Operation
{
    private function __construct(private Closure $classifier)
    {
    }

    public static function by(Closure $classifier): GroupInto
    {
        return new GroupInto(classifier: $classifier);
    }

    public function apply(iterable $elements): Generator
    {
        yield from $this->collect(elements: $elements);
    }

    public function collect(iterable $elements): array
    {
        $groups = [];
        $classifier = $this->classifier;

        foreach ($elements as $element) {
            $group = $classifier($element);
            $key = match (true) {
                !$group instanceof UnitEnum  => $group,
                $group instanceof BackedEnum => $group->value,
                default                      => $group->name
            };
            $groups[$key][] = $element;
        }

        return $groups;
    }
}
