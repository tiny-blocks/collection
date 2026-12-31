<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal;

use TinyBlocks\Collection\Internal\Operations\Operation;

final class Materialization
{
    private array $source = [];

    private array $stages = [];

    public function __construct(public private(set) ?array $cache)
    {
    }

    public function settled(): ?array
    {
        return $this->stages === [] ? ($this->cache ?? $this->source) : null;
    }

    public function evaluated(): array
    {
        $this->cache = $this->stages === []
            ? $this->source
            : Stages::collect(source: $this->source, stages: $this->stages);
        $this->source = [];
        $this->stages = [];

        return $this->cache;
    }

    public function followedBy(Operation $operation): Materialization
    {
        $pending = new Materialization(cache: null);
        $pending->source = ($this->cache ?? $this->source);
        $pending->stages = Stages::followedBy(stages: $this->stages, operation: $operation);

        return $pending;
    }
}
