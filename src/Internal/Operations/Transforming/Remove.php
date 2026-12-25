<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use Generator;
use TinyBlocks\Collection\Internal\Comparing\Sought\AnySought;
use TinyBlocks\Collection\Internal\Operations\Operands;
use TinyBlocks\Collection\Internal\Operations\Repeatable;

final readonly class Remove implements Repeatable
{
    private function __construct(private Operands $unwanted)
    {
    }

    public static function element(mixed $element): Remove
    {
        return new Remove(unwanted: Operands::from(values: [$element]));
    }

    public function apply(iterable $elements): Generator
    {
        $sought = AnySought::among(elements: $this->unwanted->values());

        foreach ($elements as $key => $value) {
            if (!$sought->matches(candidate: $value)) {
                yield $key => $value;
            }
        }
    }

    public function operands(): Operands
    {
        return $this->unwanted;
    }

    public function extendedWith(Operands $operands): Remove
    {
        return new Remove(unwanted: $this->unwanted->followedBy(operands: $operands));
    }
}
