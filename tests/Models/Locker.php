<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

final class Locker
{
    public string $lock = 'open';

    public string $combination {
        set {
            self::close(...func_get_args());
        }
    }

    public function close(string $combination): void
    {
        $this->lock = strrev($combination);
    }
}
