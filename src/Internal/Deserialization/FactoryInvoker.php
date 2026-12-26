<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionMethod;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\NamingStrategy;

final class FactoryInvoker
{
    private array $factories = [];

    public function __construct(
        private readonly NamingStrategy $naming,
        private readonly KeyPolicy $keyPolicy,
        private readonly SourceKeys $sourceKeys,
        private readonly ValueReader $valueReader
    ) {
    }

    public function invoke(string $type, string $method, mixed $source): object
    {
        $template = '%s::%s';
        $factory = $this->factories[sprintf($template, $type, $method)] ??= FactoryParameters::of(
            naming: $this->naming,
            factory: new ReflectionMethod(objectOrMethod: $type, method: $method)
        );
        $arguments = $factory->argumentsFrom(reader: $this->valueReader, source: $source);

        if (!$factory->takesWholeSource()) {
            $keys = $this->sourceKeys->of(descriptor: Descriptors::of(type: $type));
            $this->keyPolicy->unknownKeys->report(
                keys: $factory->knownKeys(propertyKeys: $keys),
                type: $type,
                source: $source
            );
        }

        return $factory->invokeWith(arguments: $arguments);
    }
}
