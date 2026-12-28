<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Collecting;
use TinyBlocks\Collection\Internal\Operations\Operation;
use TinyBlocks\Collection\Internal\Operations\Repeatable;

final readonly class Stages
{
    /**
     * @param list<Operation<int|string, mixed>> $operations
     */
    private function __construct(public array $operations)
    {
    }

    /**
     * @param list<Operation<int|string, mixed>> $operations
     */
    public static function of(array $operations): Stages
    {
        return new Stages(operations: $operations);
    }

    /**
     * @param Operation<int|string, mixed> $operation
     */
    public function followedBy(Operation $operation): Stages
    {
        $latest = array_last($this->operations);
        $isRepetition = $latest instanceof Repeatable
            && $operation instanceof Repeatable
            && $latest::class === $operation::class;

        return new Stages(operations: $isRepetition
            ? [...array_slice($this->operations, 0, -1), $latest->extendedWith(operands: $operation->operands())]
            : [...$this->operations, $operation]);
    }

    public function streamFrom(iterable $source): iterable
    {
        $elements = $source;

        foreach ($this->operations as $operation) {
            $elements = $operation->apply(elements: $elements);
        }

        return $elements;
    }

    public function materializeFrom(array $source): array
    {
        $elements = $source;
        $last = array_key_last($this->operations);

        foreach ($this->operations as $position => $operation) {
            $elements = match (true) {
                is_array($elements) && $operation instanceof Bulk       => $operation->applyToAll(elements: $elements),
                $position === $last && $operation instanceof Collecting => $operation->collect(elements: $elements),
                default                                                 => $operation->apply(elements: $elements)
            };
        }

        return is_array($elements) ? $elements : iterator_to_array($elements);
    }
}
