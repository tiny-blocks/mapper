<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Recipient
{
    public function __construct(public Handle $handle)
    {
    }

    public static function of(Handle $handle): Recipient
    {
        return new Recipient(handle: $handle);
    }
}
