<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use DateTimeImmutable;
use TinyBlocks\Vo\ValueObject;
use TinyBlocks\Vo\ValueObjectBehavior;

final class Deadline extends DateTimeImmutable implements ValueObject
{
    use ValueObjectBehavior;
}
