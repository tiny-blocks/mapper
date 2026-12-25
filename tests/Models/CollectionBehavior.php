<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use ArrayIterator;
use TinyBlocks\Mapper\Mapper;

trait CollectionBehavior
{
    private function __construct(private array $elements)
    {
    }

    public static function createFrom(iterable $elements): static
    {
        return new static(elements: is_array($elements) ? $elements : iterator_to_array($elements));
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
        return new ArrayIterator($this->elements);
    }
}
