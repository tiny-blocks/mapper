<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class LifetimePlan extends Plan
{
    public function __construct(public int $seats)
    {
        parent::__construct(period: 'lifetime');
    }
}
