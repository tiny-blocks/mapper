<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionMethod;
use TinyBlocks\Mapper\NamingStrategy;

final class FactoryInvoker
{
    private array $factories = [];

    public function __construct(private readonly NamingStrategy $naming, private readonly ValueReader $valueReader)
    {
    }

    public function invoke(string $type, string $method, mixed $source): object
    {
        $template = '%s::%s';
        $factory = $this->factories[sprintf($template, $type, $method)] ??= FactoryParameters::of(
            factory: new ReflectionMethod(objectOrMethod: $type, method: $method)
        );
        $arguments = $factory->argumentsFrom(naming: $this->naming, reader: $this->valueReader, source: $source);

        return $factory->invokeWith(arguments: $arguments);
    }
}
