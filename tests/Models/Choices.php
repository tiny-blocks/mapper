<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final class Choices
{
    public int|string $code;

    public int|bool $level;

    public int|array $sizes;

    public int|float $ratio;

    public float|bool $limit;

    public bool|string $label;

    public DateTimeImmutable|bool $expiry;

    public DateTimeImmutable|array $period;
}
