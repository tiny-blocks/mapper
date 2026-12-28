<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

class Session
{
    public string $user = '';

    public string $secret = 'kept';

    public string $device = '';
}
