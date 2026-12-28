<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class Marker
{
    public function __construct(public int $id)
    {
    }

    public function mark(string $name, string $value): void
    {
        $this->{$name} = $value;
    }
}
