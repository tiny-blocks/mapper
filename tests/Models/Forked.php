<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

trait Forked
{
    public ?parent $origin = null;
}
