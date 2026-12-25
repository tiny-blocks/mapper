<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Bid
{
    public function __construct(public string $bidder, public Tender $tender)
    {
    }
}
