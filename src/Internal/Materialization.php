<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @template TValue
 */
final readonly class Materialization
{
    /**
     * @param array<int|string, TValue>|null $cache
     * @param array<int|string, TValue> $source
     * @param list<Operation<int|string, mixed>> $stages
     */
    private function __construct(private ?array $cache, private array $source, private array $stages)
    {
    }

    /**
     * @template TElement
     * @param array<int|string, TElement> $elements
     * @return Materialization<TElement>
     */
    public static function from(array $elements): Materialization
    {
        return new Materialization(cache: $elements, source: [], stages: []);
    }

    /**
     * @return list<Operation<int|string, mixed>>
     */
    public function stages(): array
    {
        return $this->stages;
    }

    /**
     * @return array<int|string, TValue>
     */
    public function elements(): array
    {
        return ($this->cache ?? $this->source);
    }
}
