<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Repeatable;

final readonly class Merge implements Collecting, Repeatable
{
    private function __construct(private Operands $others)
    {
    }

    public static function with(iterable $other): Merge
    {
        return new Merge(others: Operands::from(values: [$other]));
    }

    public function apply(iterable $elements): Generator
    {
        foreach ([$elements, ...$this->others->values()] as $source) {
            foreach ($source as $value) {
                yield $value;
            }
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = iterator_to_array($elements, false);

        foreach ($this->others->values() as $source) {
            foreach ($source as $value) {
                $collected[] = $value;
            }
        }

        return $collected;
    }

    public function operands(): Operands
    {
        return $this->others;
    }

    public function extendedWith(Operands $operands): Merge
    {
        return new Merge(others: $this->others->followedBy(operands: $operands));
    }
}
