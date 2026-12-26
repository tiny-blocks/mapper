<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Factory;

#[Factory(method: 'closed')]
final readonly class Turnstile
{
    private function __construct(public int $entries)
    {
    }

    public static function closed(): Turnstile
    {
        return new Turnstile(entries: 0);
    }
}
