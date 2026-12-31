<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use Generator;
use TinyBlocks\Collection\Internal\Operations\Operation;

use function count;

final readonly class EagerPipeline implements Pipeline
{
    private const string SERIALIZED_KEY = "\0" . self::class . "\0materialization";

    public function __construct(private Materialization $materialization)
    {
    }

    public function size(): int
    {
        return count(($this->materialization->cache ?? $this->materialization->evaluated()));
    }

    public function pipe(Operation $operation): Pipeline
    {
        return new EagerPipeline(materialization: $this->materialization->followedBy(operation: $operation));
    }

    public function isEmpty(): bool
    {
        return $this->elements() === [];
    }

    public function settled(): ?array
    {
        return $this->materialization->settled();
    }

    public function elements(): array
    {
        return ($this->materialization->cache ?? $this->materialization->evaluated());
    }

    public function iterator(): Generator
    {
        yield from $this->elements();
    }

    public function __serialize(): array
    {
        return [self::SERIALIZED_KEY => new Materialization(cache: $this->elements())];
    }
}
