<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use stdClass;

final readonly class Snapshot
{
    public function __construct(public string $id, public ?stdClass $state = null)
    {
    }
}
