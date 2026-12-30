<?php

declare(strict_types=1);

namespace TinyBlocks\Collection;

/**
 * Defines whether array keys are preserved or discarded when materializing a Collectible.
 */
enum KeyPreservation
{
    case DISCARD;
    case PRESERVE;

    /**
     * Tells whether the keys are replaced by consecutive integers starting at zero.
     *
     * @return bool True when the keys are discarded.
     */
    public function discardsKeys(): bool
    {
        return $this === KeyPreservation::DISCARD;
    }
}
