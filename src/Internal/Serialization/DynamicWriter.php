<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use ArrayObject;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Metadata\DynamicProperties;

final readonly class DynamicWriter implements ObjectWriter
{
    public function __construct(
        private ValueWriter $writer,
        private EntriesWriter $entries,
        private DynamicProperties $dynamicProperties
    ) {
    }

    public function write(object $subject, Configuration $configuration): array|ArrayObject
    {
        $written = $this->dynamicProperties->appendedTo(
            values: (array) $this->entries->write(subject: $subject, configuration: $configuration),
            writer: $this->writer,
            instance: $subject,
            configuration: $configuration
        );

        return $written === [] ? $this->writer->emptyObject(configuration: $configuration) : $written;
    }
}
