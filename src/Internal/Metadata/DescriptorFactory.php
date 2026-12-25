<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;
use TinyBlocks\Mapper\ElementType;

final class DescriptorFactory
{
    private function __construct()
    {
    }

    public static function build(string $type): ClassDescriptor
    {
        $structure = Kind::of(type: $type);
        $reflection = class_exists($type) ? new ReflectionClass(objectOrClass: $type) : null;
        $elementTypes = ($reflection?->getAttributes(ElementType::class) ?? []);
        $declaredProperties = Properties::declaredBy(type: $type);
        $singleProperty = count($declaredProperties) === 1 ? array_first($declaredProperties) : null;
        $isWrapper = $structure === Kind::OBJECT && $singleProperty?->collapsesInto(owner: $type);

        return new ClassDescriptor(
            kind: $isWrapper ? Kind::WRAPPER : $structure,
            type: $type,
            cases: $structure->casesOf(type: $type),
            reflection: $reflection,
            elementType: $elementTypes === [] ? null : $elementTypes[0]->newInstance()->type,
            scalarCodecs: ScalarCodecs::bindingsOf(type: $type),
            singleProperty: $singleProperty,
            declaredProperties: $declaredProperties,
            hydratedProperties: array_filter(
                $declaredProperties,
                static fn(DeclaredProperty $property): bool => !$property->isComputed()
            )
        );
    }
}
