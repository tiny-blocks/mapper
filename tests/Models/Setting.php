<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Setting
{
    public function __construct(public array|string $choice)
    {
    }
}
