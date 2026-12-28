<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final class Takeoff extends DateTimeImmutable
{
    public string $takeoff = 'scheduled';
}
