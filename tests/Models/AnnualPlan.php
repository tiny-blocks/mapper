<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class AnnualPlan extends Plan
{
    public function __construct(public int $seats = 1, string $period = 'yearly')
    {
        parent::__construct(period: $period);
    }
}
