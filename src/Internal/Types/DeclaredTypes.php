<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use ReflectionNamedType;
use ReflectionType;

final class DeclaredTypes
{
    private function __construct()
    {
    }

    public static function of(?ReflectionType $type): DeclaredType
    {
        if (!$type instanceof ReflectionNamedType) {
            return new OpenType();
        }

        $name = $type->getName();
        $declared = match (true) {
            $name === 'int'    => new IntegerType(),
            $name === 'bool'   => new BooleanType(),
            $type->isBuiltin() => new BuiltinType(),
            default            => new ClassType(class: $name)
        };

        return $declared instanceof ClassType && $type->allowsNull() ? new NullableType(type: $declared) : $declared;
    }
}
