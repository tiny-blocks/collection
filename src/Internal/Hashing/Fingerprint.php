<?php

declare(strict_types=1);

namespace TinyBlocks\Collection\Internal\Hashing;

use TinyBlocks\Collection\Internal\Retention;

final class Fingerprint
{
    private const string ALGORITHM = 'xxh128';

    private function __construct()
    {
    }

    public static function of(iterable $elements): string
    {
        $context = hash_init(self::ALGORITHM);

        Retention::during(read: static function () use ($context, $elements): void {
            foreach ($elements as $element) {
                $digest = Digest::into(context: $context);
                $digest->include(values: [$element]);

                foreach ($digest->nested() as $value) {
                    $digest->include(values: Content::of(value: $value));
                }
            }
        });

        return hash_final($context);
    }
}
