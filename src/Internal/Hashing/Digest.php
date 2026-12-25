<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Hashing;

use Generator;
use HashContext;

final class Digest
{
    private const string END = '}';
    private const string NESTED = '{';
    private const int NESTED_VALUES = 1000;

    private array $nested = [];

    private function __construct(private readonly HashContext $context)
    {
    }

    public static function into(HashContext $context): Digest
    {
        return new Digest(context: $context);
    }

    public function nested(): Generator
    {
        for ($position = 0; isset($this->nested[$position]); $position++) {
            yield $this->nested[$position];
        }
    }

    public function include(iterable $values): void
    {
        foreach ($values as $value) {
            $isNested = is_array($value) || is_object($value);

            if ($isNested && count($this->nested) < self::NESTED_VALUES) {
                $this->nested[] = $value;
            }

            hash_update($this->context, match (true) {
                $isNested        => self::NESTED,
                is_float($value) => serialize($value + 0.0),
                default          => serialize($value)
            });
        }

        hash_update($this->context, self::END);
    }
}
