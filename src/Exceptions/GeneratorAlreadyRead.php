<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Exceptions;

use LogicException;

/**
 * Raised when a lazy collection needs elements of a generator that was already read.
 */
final class GeneratorAlreadyRead extends LogicException
{
    private const string REASON = 'A generator can be read only once. Pass a closure that creates it to '
        . 'createLazyFromClosure to read the collection again.';

    public function __construct()
    {
        parent::__construct(message: self::REASON);
    }
}
