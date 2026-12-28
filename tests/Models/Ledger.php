<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use AllowDynamicProperties;

#[AllowDynamicProperties]
final class Ledger
{
    public int $pages = 0;

    public string $openedBy = '';
}
