<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Exceptions;

use LogicException;

/**
 * Raised when a lazy collection needs elements of a source that can be read only once and was already read.
 *
 * Such a source is a generator, a `PDOStatement`, or a `NoRewindIterator`.
 */
final class GeneratorAlreadyRead extends LogicException
{
    private const string REASON = 'The source of the collection can be read only once. Pass a closure that '
        . 'creates it to createLazyFromClosure to read the collection again.';

    public function __construct()
    {
        parent::__construct(message: self::REASON);
    }
}
