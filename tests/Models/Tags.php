<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Collection\Models;

use TinyBlocks\Collection\Collection;
use TinyBlocks\Mapper\ScalarCodec;

/**
 * @extends Collection<string>
 */
#[ScalarCodec(decode: 'fromText', encode: 'toText')]
final class Tags extends Collection
{
    public static function fromText(string $text): Tags
    {
        return Tags::createFrom(elements: explode(',', $text));
    }

    public function toText(): string
    {
        return $this->joinToString(separator: ',');
    }
}
