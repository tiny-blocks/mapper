<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;

use function array_first;
use function class_exists;
use function count;

final class DescriptorFactory
{
    private function __construct()
    {
    }

    public static function build(string $type): ClassDescriptor
    {
        $reflection = class_exists($type) ? new ReflectionClass(objectOrClass: $type) : null;
        $attributes = ClassAttributes::of(reflection: $reflection);
        $scalarCodecs = ScalarCodecs::declaredBy(reflection: $reflection);
        $structure = Kind::of(type: $type, scalarCodecs: $scalarCodecs);
        $declaredProperties = Properties::declaredBy(reflection: $reflection);
        $singleProperty = count($declaredProperties) === 1 ? array_first($declaredProperties) : null;
        $isWrapper = $structure === Kind::OBJECT && $singleProperty?->collapsesInto(owner: $type);
        $kind = $isWrapper ? Kind::WRAPPER : $structure;

        return new ClassDescriptor(
            form: $kind->formOf(factory: $attributes->factory, property: $singleProperty, scalarCodecs: $scalarCodecs),
            kind: $kind,
            type: $type,
            factory: $attributes->factory,
            reflection: $reflection,
            elementType: $attributes->elementType,
            scalarCodecs: $scalarCodecs,
            singleProperty: $singleProperty,
            dynamicProperties: Properties::areExtensible(reflection: $reflection)
                ? DynamicProperties::of(reflection: $reflection)
                : null,
            declaredProperties: $declaredProperties
        );
    }
}
