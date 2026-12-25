<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;

final readonly class CollectionWriter
{
    public function __construct(private ValueWriter $valueWriter)
    {
    }

    public function write(iterable $values, Configuration $configuration): array
    {
        $written = [];

        foreach ($values as $key => $element) {
            $written[$key] = $this->valueWriter->write(value: $element, configuration: $configuration);
        }

        return $configuration->arrangeKeys(values: $written);
    }
}
