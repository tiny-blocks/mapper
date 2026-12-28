<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Mapper\Models;

use DomainException;
use IteratorAggregate;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\IterableMappable;

#[ElementType(Voyage::class)]
final class Voyages implements IteratorAggregate, IterableMappable
{
    use CollectionBehavior;

    public static function createFrom(iterable $elements): static
    {
        $voyages = [...$elements];

        return $voyages === []
            ? throw new DomainException(message: 'At least one voyage must be planned.')
            : new Voyages(elements: $voyages);
    }
}
