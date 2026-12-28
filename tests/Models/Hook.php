<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Hook
{
    /** @var callable|null */
    public $action;

    public function __construct(?callable $action)
    {
        $this->action = $action;
    }
}
