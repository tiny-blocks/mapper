<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Task
{
    public function __construct(public string $name, public Priority $priority)
    {
    }
}
