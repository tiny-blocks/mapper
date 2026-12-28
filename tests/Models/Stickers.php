<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;
use TinyBlocks\Mapper\Mapper;

#[ElementType(MemberId::class)]
final readonly class Stickers implements IteratorAggregate, IterableMappable
{
    private function __construct(private array $entries)
    {
    }

    public static function createFrom(iterable $entries): Stickers
    {
        return new Stickers(entries: iterator_to_array($entries));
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
