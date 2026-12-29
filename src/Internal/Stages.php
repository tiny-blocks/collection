<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Bulk;
use TinyBlocks\Collection\Internal\Operations\Elementwise;
use TinyBlocks\Collection\Internal\Operations\Fusible;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function is_array;

final class Stages
{
    private function __construct()
    {
    }

    /**
     * @param non-empty-list<Operation<int|string, mixed>> $stages
     * @return non-empty-list<Operation<int|string, mixed>>
     */
    public static function fused(array $stages): array
    {
        $run = [];
        $fused = [];
        $first = array_shift($stages);

        foreach ($stages as $stage) {
            $isAbsorbed = $first instanceof Fusible && $first->absorbs(operation: $stage);

            if ($isAbsorbed) {
                $run[] = $stage;
            } else {
                $fused[] = Stages::joined(run: $run, first: $first);
                $run = [];
                $first = $stage;
            }
        }

        return [...$fused, Stages::joined(run: $run, first: $first)];
    }

    /**
     * @param list<Operation<int|string, mixed>> $run
     * @param Operation<int|string, mixed> $first
     * @return Operation<int|string, mixed>
     */
    private static function joined(array $run, Operation $first): Operation
    {
        return $first instanceof Fusible && $run !== [] ? $first->fusedWith(operations: $run) : $first;
    }

    /**
     * @param list<Operation<int|string, mixed>> $stages
     */
    public static function stream(iterable $source, array $stages): iterable
    {
        $elements = $source;
        $fused = $stages === [] ? [] : Stages::fused(stages: $stages);

        foreach ($fused as $stage) {
            $elements = $stage->apply(elements: $elements);
        }

        return $elements;
    }

    /**
     * @param non-empty-list<Operation<int|string, mixed>> $stages
     */
    public static function collect(array $source, array $stages): array
    {
        $fused = Stages::fused(stages: $stages);
        $last = array_pop($fused);
        $elements = $source;

        foreach ($fused as $stage) {
            $elements = is_array($elements) && $stage instanceof Bulk
                ? $stage->collect(elements: $elements)
                : $stage->apply(elements: $elements);
        }

        return $last->collect(elements: $elements);
    }

    /**
     * @param list<Operation<int|string, mixed>> $stages
     * @param Operation<int|string, mixed> $operation
     * @return non-empty-list<Operation<int|string, mixed>>
     */
    public static function followedBy(array $stages, Operation $operation): array
    {
        $latest = array_last($stages);
        $isRepetition = $latest instanceof Fusible
            && !$latest instanceof Elementwise
            && $latest->absorbs(operation: $operation);

        return $isRepetition
            ? [...array_slice($stages, 0, -1), $latest->fusedWith(operations: [$operation])]
            : [...$stages, $operation];
    }
}
