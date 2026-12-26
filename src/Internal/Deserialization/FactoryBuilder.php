<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionMethod;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\NamingStrategy;
use TypeError;
use ValueError;

final class FactoryBuilder implements ObjectBuilder
{
    private array $factories = [];

    public function __construct(
        private readonly NamingStrategy $naming,
        private readonly KeyPolicy $keyPolicy,
        private readonly SourceKeys $sourceKeys,
        private readonly ValueReader $valueReader
    ) {
    }

    public function fromValue(mixed $value, ClassDescriptor $descriptor): object
    {
        return $this->fromEntries(
            source: [$this->sourceKeys->firstOf(descriptor: $descriptor) => $value],
            descriptor: $descriptor
        );
    }

    public function fromEntries(array $source, ClassDescriptor $descriptor): object
    {
        $type = $descriptor->type;
        $keys = $this->sourceKeys->of(descriptor: $descriptor);
        $single = $descriptor->singleProperty;
        $factory = $this->factories[$type] ??= FactoryParameters::of(
            naming: $this->naming,
            factory: new ReflectionMethod(objectOrMethod: $type, method: $descriptor->factory)
        );
        [$knownKeys, $arguments] = is_null($single)
            ? [
                $factory->knownKeys(propertyKeys: $keys),
                $factory->namedArguments(reader: $this->valueReader, source: $source)
            ]
            : [
                $keys,
                $factory->soleArguments(key: $keys[$single->name], reader: $this->valueReader, source: $source)
            ];

        $this->keyPolicy->unknownKeys->report(keys: $knownKeys, type: $type, source: $source);

        try {
            return $factory->invokeWith(arguments: $arguments);
        } catch (TypeError | ValueError $failure) {
            throw Refusal::ofType(type: $type)->causedBy(failure: $failure);
        }
    }
}
