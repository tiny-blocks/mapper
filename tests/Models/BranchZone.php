<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DateTimeZone;

final class BranchZone extends DateTimeZone
{
    public ?string $branch = null;
}
