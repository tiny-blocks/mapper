<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Notice
{
    public function __construct(public string $body, public string $type)
    {
    }
}
