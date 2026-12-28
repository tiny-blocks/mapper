<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use AllowDynamicProperties;
use ReflectionClass;
use ReflectionProperty;
use TinyBlocks\Mapper\Transient;

use function array_column;
use function array_filter;
use function array_first;
use function array_map;
use function count;
use function is_null;

final class Properties
{
    private function __construct()
    {
    }

    public static function singleOf(?ReflectionClass $reflection): ?DeclaredProperty
    {
        $declared = Properties::declaredBy(reflection: $reflection);

        return count($declared) === 1 ? array_first($declared) : null;
    }

    /** @return array<string, DeclaredProperty> */
    public static function declaredBy(?ReflectionClass $reflection): array
    {
        if (is_null($reflection)) {
            return [];
        }

        $collected = [];
        $isInstance = static fn(ReflectionProperty $property): bool => !$property->isStatic();
        $parameters = array_column(($reflection->getConstructor()?->getParameters() ?? []), null, 'name');

        for ($class = $reflection; $class instanceof ReflectionClass; $class = $class->getParentClass()) {
            $collected += array_column(array_filter($class->getProperties(), $isInstance), null, 'name');
        }

        $mapped = array_filter(
            $collected,
            static fn(ReflectionProperty $property): bool => $property->getAttributes(Transient::class) === []
        );

        return array_map(
            static fn(ReflectionProperty $property): DeclaredProperty => DeclaredProperty::from(
                property: $property->class === $reflection->name
                    ? $property
                    : new ReflectionProperty($property->class, $property->name),
                parameter: ($parameters[$property->name] ?? null)
            ),
            $mapped
        );
    }

    public static function areExtensible(?ReflectionClass $reflection): bool
    {
        $isExtensible = false;

        for ($class = $reflection; $class instanceof ReflectionClass; $class = $class->getParentClass()) {
            $isExtensible = $isExtensible || $class->getAttributes(AllowDynamicProperties::class) !== [];
        }

        return $isExtensible && !$reflection->hasMethod('__set');
    }
}
