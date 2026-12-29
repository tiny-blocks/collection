<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Operations\Transforming;

use TinyBlocks\Collection\Internal\Operations\Elementwise;
use TinyBlocks\Collection\Internal\Operations\Operation;

trait ElementwiseFusion
{
    public function absorbs(Operation $operation): bool
    {
        return $operation instanceof Elementwise;
    }

    public function fusedWith(array $operations): Operation
    {
        return Fused::from(operations: [$this, ...$operations]);
    }
}
