<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use ReflectionNamedType;
use ReflectionType;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

final class DeclaredTypes
{
    private function __construct()
    {
    }

    public static function of(?ReflectionType $type, string $owner): DeclaredType
    {
        if (!$type instanceof ReflectionNamedType) {
            return OpenType::from(type: $type);
        }

        $name = $type->getName();
        $declared = match (true) {
            $name === 'int'    => new IntegerType(),
            $name === 'bool'   => new BooleanType(),
            $name === 'string' => new TextType(),
            $type->isBuiltin() => new BuiltinType(form: ValueForm::of(type: $type), name: $name),
            default            => ClassType::named(name: $name, owner: $owner)
        };

        return $declared instanceof ClassType && $type->allowsNull() ? new NullableType(type: $declared) : $declared;
    }
}
