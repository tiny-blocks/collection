<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a segment is requested from a position before the first element.
 */
final class NegativeSliceOffset extends InvalidArgumentException
{
}
