<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Subscription
{
    public function __construct(
        public string $plan,
        public int $seats = 5,
        public ?string $coupon = null,
        public Currency $currency = Currency::BRL
    ) {
    }
}
