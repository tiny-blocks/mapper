<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\Metadata\DynamicProperties;

use function get_mangled_object_vars;
use function is_scalar;

final readonly class EntriesWriter implements ObjectWriter
{
    /**
     * @param array<string, string> $keys
     * @param array<string, DeclaredProperty> $properties
     */
    public function __construct(
        private array $keys,
        private ValueWriter $writer,
        private array $properties,
        private ?DynamicProperties $dynamicProperties
    ) {
    }

    public function write(object $subject, Configuration $configuration): array
    {
        $values = [];
        $stored = get_mangled_object_vars($subject);
        $skipped = match ($configuration->omitsNulls()) {
            true  => null,
            false => $this
        };

        foreach ($configuration->retainFields(fields: $this->properties) as $name => $property) {
            $value = ($stored[$property->slot] ?? $property->valueOr(absent: $skipped, instance: $subject));

            if ($value === $skipped) {
                continue;
            }

            $values[$this->keys[$name]] = is_scalar($value)
                ? $value
                : $this->writer->write(value: $value, configuration: $configuration);
        }

        return ($this->dynamicProperties?->appendedTo(
            values: $values,
            writer: $this->writer,
            instance: $subject,
            configuration: $configuration
        ) ?? $values);
    }
}
