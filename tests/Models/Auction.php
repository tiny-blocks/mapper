<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class Auction extends Listing
{
    public string $closesAt = '';
}
