<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use Uri\WhatWg\Url;

final readonly class Website
{
    public function __construct(public Url $url, public string $name)
    {
    }
}
