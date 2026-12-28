<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Operation;

/**
 * @template TValue
 */
final class Materialization
{
    /**
     * @var array<int|string, TValue>|null
     */
    private ?array $cache = null;

    /**
     * @param array<int|string, TValue> $source
     * @param list<Operation<int|string, mixed>> $stages
     */
    private function __construct(private array $source, private array $stages)
    {
    }

    /**
     * @template TElement
     * @param array<int|string, TElement> $source
     * @return Materialization<TElement>
     */
    public static function from(array $source): Materialization
    {
        return new Materialization(source: $source, stages: []);
    }

    /**
     * @return array<int|string, TValue>
     */
    public function elements(): array
    {
        if (is_null($this->cache)) {
            /** @var array<int|string, TValue> $resolved */
            $resolved = Stages::of(operations: $this->stages)->materializeFrom(source: $this->source);
            $this->cache = $resolved;
            $this->source = [];
            $this->stages = [];
        }

        return $this->cache;
    }

    /**
     * @param Operation<int|string, mixed> $operation
     * @return Materialization<TValue>
     */
    public function withStage(Operation $operation): Materialization
    {
        return is_null($this->cache)
            ? new Materialization(
                source: $this->source,
                stages: Stages::of(operations: $this->stages)->followedBy(operation: $operation)->operations
            )
            : new Materialization(source: $this->cache, stages: [$operation]);
    }

    public function __serialize(): array
    {
        $this->elements();

        return get_mangled_object_vars($this);
    }
}
