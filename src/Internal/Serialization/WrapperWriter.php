<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;

use function is_scalar;

final readonly class WrapperWriter implements ObjectWriter
{
    public function __construct(
        private ValueWriter $writer,
        private DeclaredProperty $property,
        private ClassDescriptor $descriptor
    ) {
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        $dynamic = ($this->descriptor->dynamicProperties?->heldBy(instance: $subject) ?? []);
        $value = $dynamic === [] ? $this->property->valueOr(absent: $this, instance: $subject) : $this;

        if ($value === $this) {
            return $this->writer->entriesOf(type: $this->descriptor->type)->write(
                subject: $subject,
                configuration: $configuration
            );
        }

        return is_scalar($value) ? $value : $this->writer->write(value: $value, configuration: $configuration);
    }
}
