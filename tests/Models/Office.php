<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeZone;

final readonly class Office
{
    public function __construct(public string $city, public DateTimeZone $zone)
    {
    }
}
