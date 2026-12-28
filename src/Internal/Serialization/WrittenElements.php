<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use Generator;
use IteratorAggregate;
use TinyBlocks\Mapper\Configuration;
use Traversable;

use function is_scalar;

final readonly class WrittenElements implements IteratorAggregate
{
    public function __construct(
        private Traversable $elements,
        private ValueWriter $valueWriter,
        private Configuration $configuration
    ) {
    }

    public function getIterator(): Generator
    {
        foreach ($this->elements as $key => $element) {
            yield $key => is_scalar($element)
                ? $element
                : $this->valueWriter->write(value: $element, configuration: $this->configuration);
        }
    }
}
