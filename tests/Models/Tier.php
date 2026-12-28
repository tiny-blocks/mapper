<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

enum Tier: string implements Coded
{
    case GOLD = 'gold';
    case SILVER = 'silver';
}
