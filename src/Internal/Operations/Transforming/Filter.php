<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Closure;
use Generator;
use TinyBlocks\Collection\Internal\Operations\Collecting;

final readonly class Filter implements Collecting
{
    private function __construct(private Closure $predicate)
    {
    }

    public static function matching(?Closure ...$predicates): Filter
    {
        $declared = array_filter($predicates);
        $first = $declared === []
            ? static fn(mixed $value, mixed $key): bool => (bool)$value
            : array_shift($declared);

        return new Filter(predicate: $declared === [] ? $first : array_reduce(
            $declared,
            static fn(Closure $carry, Closure $predicate): Closure
                => static fn(mixed $value, mixed $key): bool => $carry($value, $key) && $predicate($value, $key),
            $first
        ));
    }

    public function apply(iterable $elements): Generator
    {
        $predicate = $this->predicate;

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                yield $key => $value;
            }
        }
    }

    public function collect(iterable $elements): array
    {
        $collected = [];
        $predicate = $this->predicate;

        foreach ($elements as $key => $value) {
            if ($predicate($value, $key)) {
                $collected[$key] = $value;
            }
        }

        return $collected;
    }
}
