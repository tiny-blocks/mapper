<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;
use ReflectionProperty;
use TinyBlocks\Mapper\Transient;

final class Properties
{
    private function __construct()
    {
    }

    public static function singleOf(string $type): ?DeclaredProperty
    {
        $declared = Properties::declaredBy(type: $type);

        return count($declared) === 1 ? array_first($declared) : null;
    }

    public static function declaredBy(string $type): array
    {
        if (!class_exists($type)) {
            return [];
        }

        $collected = [];
        $constructor = new ReflectionClass(objectOrClass: $type)->getConstructor();
        $isMapped = static fn(ReflectionProperty $property): bool => !$property->isStatic()
            && $property->getAttributes(Transient::class) === [];

        foreach ([$type, ...class_parents($type)] as $class) {
            foreach (array_filter(new ReflectionClass($class)->getProperties(), $isMapped) as $property) {
                $collected[$property->getName()] ??= DeclaredProperty::from(
                    property: $property,
                    constructor: $constructor
                );
            }
        }

        return $collected;
    }
}
