<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Mappings\FactoryMapping;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;

use function in_array;
use function is_null;

final readonly class ScalarRoute
{
    public function __construct(private MappingRegistry $registry)
    {
    }

    public function isCircular(string $type, string ...$opened): bool
    {
        $rule = $this->registry->builderOf(type: $type);
        $visited = [$type, ...$opened];
        $descriptor = Descriptors::of(type: $type);

        $next = match (true) {
            $rule instanceof FactoryMapping     => ClassNames::ofParameters(
                type: $type,
                method: $rule->method
            )->sole(),
            !is_null($rule),
            !$descriptor->kind->opensScalars() => null,
            is_null($descriptor->factory)       => $descriptor->singleProperty?->type->className(),
            default                            => ClassNames::ofParameters(
                type: $type,
                method: $descriptor->factory
            )->first()
        };

        return !is_null($next) && (in_array($next, $visited, true) || $this->isCircular($next, ...$visited));
    }
}
