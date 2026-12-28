<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use TinyBlocks\Mapper\Transient;

final class PublicSession extends Session
{
    #[Transient]
    public string $secret = 'kept';
}
