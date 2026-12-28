<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeImmutable;

final class Milestone extends DateTimeImmutable
{
    private function __construct(int $year)
    {
        parent::__construct(sprintf('%d-01-01', $year));
    }

    public static function startOf(int $year): Milestone
    {
        return new Milestone(year: $year);
    }
}
