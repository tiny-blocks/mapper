<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Serialization\ValueWriter;

use function array_column;
use function array_diff_key;
use function array_filter;
use function array_map;
use function is_null;
use function str_starts_with;

final readonly class DynamicProperties
{
    private function __construct(private array $declared, private ReflectionClass $reflection)
    {
    }

    public static function of(ReflectionClass $reflection): DynamicProperties
    {
        $declared = [];

        for ($class = $reflection; $class instanceof ReflectionClass; $class = $class->getParentClass()) {
            $declared += array_column($class->getProperties(), 'name', 'name');
        }

        return new DynamicProperties(declared: $declared, reflection: $reflection);
    }

    public function among(array $entries): array
    {
        return array_filter(
            array_diff_key($entries, $this->declared),
            static fn(int|string $name): bool => !str_starts_with((string) $name, "\0"),
            ARRAY_FILTER_USE_KEY
        );
    }

    public function heldBy(object $instance): array
    {
        return $this->among(entries: (array) $this->reflection->initializeLazyObject($instance));
    }

    public function appendedTo(
        array $values,
        ValueWriter $writer,
        object $instance,
        Configuration $configuration
    ): array {
        $held = $configuration->retainFields(fields: $this->heldBy(instance: $instance));
        $kept = $configuration->omitsNulls()
            ? array_filter($held, static fn(mixed $value): bool => !is_null($value))
            : $held;
        $written = array_map(
            static fn(mixed $value): mixed => $writer->write(value: $value, configuration: $configuration),
            $kept
        );

        return ($values + $written);
    }
}
