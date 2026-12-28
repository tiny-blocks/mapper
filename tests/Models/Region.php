<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeZone;

final readonly class Region
{
    public function __construct(public DateTimeZone $zone)
    {
    }
}
