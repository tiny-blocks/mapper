<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Search
{
    public function __construct(public ?Labels $labels)
    {
    }
}
