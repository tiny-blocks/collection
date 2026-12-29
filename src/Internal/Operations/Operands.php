<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations;

use function count;

final readonly class Operands
{
    /**
     * @param list<list<mixed>> $chunks
     */
    private function __construct(private array $chunks)
    {
    }

    public static function from(array $values): Operands
    {
        return new Operands(chunks: [array_values($values)]);
    }

    public function values(): array
    {
        return array_merge(...$this->chunks);
    }

    public function followedBy(Operands ...$operands): Operands
    {
        $chunks = $this->chunks;
        $latest = [];

        foreach ($operands as $following) {
            array_push($latest, ...$following->values());
        }

        while ($chunks !== [] && count(array_last($chunks)) <= count($latest)) {
            $latest = array_merge(array_pop($chunks), $latest);
        }

        return new Operands(chunks: [...$chunks, $latest]);
    }

    public function haveObjects(): bool
    {
        return array_any($this->values(), static fn(mixed $value): bool => is_object($value));
    }
}
