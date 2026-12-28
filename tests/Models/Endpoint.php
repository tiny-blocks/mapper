<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use Uri\Rfc3986\Uri;

final readonly class Endpoint
{
    public function __construct(public Uri $uri, public string $name)
    {
    }
}
