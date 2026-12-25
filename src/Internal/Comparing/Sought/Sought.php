<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Comparing\Sought;

/**
 * An element being looked for, prepared once and then compared with many candidates.
 */
interface Sought
{
    /**
     * Tells whether the candidate is equal to the element being looked for.
     *
     * @param mixed $candidate The element of the collection.
     * @return bool True when both are equal, false otherwise.
     */
    public function matches(mixed $candidate): bool;
}
