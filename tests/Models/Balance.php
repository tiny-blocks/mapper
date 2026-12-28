<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use BcMath\Number;

final readonly class Balance
{
    public function __construct(public string $owner, public Number $total)
    {
    }
}
