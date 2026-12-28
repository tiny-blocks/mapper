<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

final readonly class Chain implements IteratorAggregate
{
    public function __construct(public ?Chain $next)
    {
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator([$this->next]);
    }
}
