<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing;

final class ComparedPairs
{
    private array $pairs = [];

    public function isRepeated(object $left, object $right): bool
    {
        $leftId = spl_object_id($left);
        $rightId = spl_object_id($right);
        $isRepeated = isset($this->pairs[$leftId][$rightId]);
        $this->pairs[$leftId][$rightId] = [$left, $right];

        return $isRepeated;
    }
}
