<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class Registry
{
    public string $name = '';

    public int $entries = 0;

    public function __set(string $name, mixed $value): void
    {
        $this->entries++;
    }
}
