<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;

use function is_array;
use function is_scalar;

final readonly class CollectionWriter
{
    public function __construct(private ValueWriter $valueWriter)
    {
    }

    public function write(iterable $values, Configuration $configuration): array
    {
        if (!is_array($values)) {
            return $configuration->arrangeKeys(values: new WrittenElements(
                elements: $values,
                valueWriter: $this->valueWriter,
                configuration: $configuration
            ));
        }

        $written = [];

        foreach ($values as $key => $element) {
            $written[$key] = is_scalar($element)
                ? $element
                : $this->valueWriter->write(value: $element, configuration: $configuration);
        }

        return $configuration->arrangeKeys(values: $written);
    }
}
