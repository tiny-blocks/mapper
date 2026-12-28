<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Alias
{
    public function __construct(public Nickname $nickname)
    {
    }
}
