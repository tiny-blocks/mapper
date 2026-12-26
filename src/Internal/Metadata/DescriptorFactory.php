<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;

final class DescriptorFactory
{
    private function __construct()
    {
    }

    public static function build(string $type): ClassDescriptor
    {
        $structure = Kind::of(type: $type);
        $reflection = class_exists($type) ? new ReflectionClass(objectOrClass: $type) : null;
        $attributes = ClassAttributes::of(reflection: $reflection);
        $scalarCodecs = ScalarCodecs::bindingsOf(type: $type);
        $declaredProperties = Properties::declaredBy(type: $type);
        $singleProperty = count($declaredProperties) === 1 ? array_first($declaredProperties) : null;
        $isWrapper = $structure === Kind::OBJECT && $singleProperty?->collapsesInto(owner: $type);
        $kind = $isWrapper ? Kind::WRAPPER : $structure;

        return new ClassDescriptor(
            form: $kind->formOf(factory: $attributes->factory, property: $singleProperty, scalarCodecs: $scalarCodecs),
            kind: $kind,
            type: $type,
            cases: $structure->casesOf(type: $type),
            factory: $attributes->factory,
            reflection: $reflection,
            elementType: $attributes->elementType,
            scalarCodecs: $scalarCodecs,
            singleProperty: $singleProperty,
            declaredProperties: $declaredProperties,
            hydratedProperties: array_filter(
                $declaredProperties,
                static fn(DeclaredProperty $property): bool => !$property->isComputed()
            )
        );
    }
}
