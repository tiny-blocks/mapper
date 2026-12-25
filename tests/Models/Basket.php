<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final readonly class Basket
{
    public function __construct(public string $owner, public LineItem $lineItem)
    {
    }
}
