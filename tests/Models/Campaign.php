<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Campaign
{
    public function __construct(public Discounts $discounts)
    {
    }
}
