<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use BcMath\Number;

final readonly class Rate
{
    public function __construct(public Number $percent)
    {
    }
}
