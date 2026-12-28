<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final class Rental
{
    public string $vehicle = '';

    public DateTimeImmutable|array $period = [];
}
