<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use IteratorAggregate;
use TinyBlocks\Mapper\IterableMappable;
use TinyBlocks\Mapper\Mapper;

final readonly class Keywords implements IteratorAggregate, IterableMappable
{
    private function __construct(private array $entries)
    {
    }

    public static function createFrom(iterable $entries): Keywords
    {
        return new Keywords(entries: iterator_to_array($entries));
    }

    public function toJson(): string
    {
        return Mapper::create()->toJson(source: $this);
    }

    public function toArray(): array
    {
        return Mapper::create()->toArray(source: $this);
    }

    public function getIterator(): ArrayIterator
    {
        return new ArrayIterator($this->entries);
    }
}
