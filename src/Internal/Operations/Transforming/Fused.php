<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Elementwise;
use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @implements Operation<int|string, mixed>
 */
final readonly class Fused implements Operation
{
    /**
     * @param list<Closure> $closures
     * @param list<bool> $selections
     */
    private function __construct(private array $closures, private array $selections)
    {
    }

    /**
     * @param list<Elementwise<int|string, mixed>> $operations
     */
    public static function from(array $operations): Fused
    {
        $steps = [];

        foreach ($operations as $operation) {
            $steps[] = $operation->steps();
        }

        $steps = array_merge(...$steps);

        return new Fused(closures: array_column($steps, 0), selections: array_column($steps, 1));
    }

    public function apply(iterable $elements): Generator
    {
        foreach ($elements as $key => $value) {
            if ($this->keeps(key: $key, value: $value)) {
                yield $key => $value;
            }
        }
    }

    private function keeps(mixed &$key, mixed &$value): bool
    {
        foreach ($this->closures as $position => $closure) {
            if (!$this->selections[$position]) {
                $value = $closure($value, $key);
                continue;
            }

            if (!$closure($value, $key)) {
                return false;
            }
        }

        return true;
    }

    public function collect(iterable $elements): array
    {
        $collected = [];

        foreach ($elements as $key => $value) {
            if ($this->keeps(key: $key, value: $value)) {
                $collected[$key] = $value;
            }
        }

        return $collected;
    }
}
