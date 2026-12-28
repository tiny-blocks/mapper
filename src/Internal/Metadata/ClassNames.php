<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use ReflectionMethod;
use ReflectionParameter;
use TinyBlocks\Mapper\Internal\Types\DeclaredTypes;

use function array_first;
use function array_map;
use function count;
use function in_array;
use function is_null;
use function method_exists;

final readonly class ClassNames
{
    /** @param array<int|string, string|null> $names */
    private function __construct(private array $names)
    {
    }

    public static function none(): ClassNames
    {
        return new ClassNames(names: []);
    }

    public static function builtInto(string $type, ?string $factory): ClassNames
    {
        $method = ($factory ?? Descriptors::of(type: $type)->factory);

        return is_null($method)
            ? ClassNames::ofProperties(type: $type)
            : ClassNames::ofParameters(type: $type, method: $method);
    }

    public static function ofParameters(string $type, string $method): ClassNames
    {
        if (!method_exists($type, $method)) {
            return ClassNames::none();
        }

        $factory = new ReflectionMethod(objectOrMethod: $type, method: $method);

        return new ClassNames(names: array_map(
            static fn(ReflectionParameter $parameter): ?string => DeclaredTypes::of(
                type: $parameter->getType(),
                owner: $factory->class
            )->className(),
            $factory->getParameters()
        ));
    }

    public static function ofProperties(string $type): ClassNames
    {
        return new ClassNames(names: array_map(
            static fn(DeclaredProperty $property): ?string => $property->type->className(),
            Descriptors::of(type: $type)->declaredProperties
        ));
    }

    public function sole(): ?string
    {
        return count($this->names) === 1 ? $this->first() : null;
    }

    public function first(): ?string
    {
        return array_first($this->names);
    }

    public function include(string $class): bool
    {
        return in_array($class, $this->names, true);
    }
}
