<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionClass;
use TinyBlocks\Mapper\ElementType;
use TinyBlocks\Mapper\Factory;

final readonly class ClassAttributes
{
    private function __construct(public ?string $factory, public ?string $elementType)
    {
    }

    public static function of(?ReflectionClass $reflection): ClassAttributes
    {
        $factory = ($reflection?->getAttributes(Factory::class)[0] ?? null);
        $elementType = ($reflection?->getAttributes(ElementType::class)[0] ?? null);

        return new ClassAttributes(
            factory: $factory?->newInstance()->method,
            elementType: $elementType?->newInstance()->type
        );
    }
}
