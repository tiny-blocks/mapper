<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionMethod;
use ReflectionParameter;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\NamingStrategy;

final readonly class FactoryParameters
{
    private array $keys;

    private array $parameters;

    private function __construct(private ReflectionMethod $factory, FactoryParameter ...$parameters)
    {
        $this->keys = array_map(static fn(FactoryParameter $parameter): string => $parameter->key, $parameters);
        $this->parameters = $parameters;
    }

    public static function of(NamingStrategy $naming, ReflectionMethod $factory): FactoryParameters
    {
        return new FactoryParameters($factory, ...array_map(
            static fn(ReflectionParameter $parameter): FactoryParameter => FactoryParameter::of(
                naming: $naming,
                parameter: $parameter
            ),
            $factory->getParameters()
        ));
    }

    public function knownKeys(array $propertyKeys): array
    {
        return [...$propertyKeys, ...$this->keys];
    }

    public function invokeWith(array $arguments): object
    {
        return $this->factory->invokeArgs(null, $arguments);
    }

    public function argumentsFrom(ValueReader $reader, mixed $source): array
    {
        if ($this->takesWholeSource()) {
            return [$this->parameters[0]->resolve(value: $source, reader: $reader)];
        }

        if (!is_array($source)) {
            $template = 'Factory with multiple parameters requires an array source, got %s.';

            throw new UnmappableSource(message: sprintf($template, get_debug_type($source)));
        }

        return $this->namedArguments(reader: $reader, source: $source);
    }

    public function soleArguments(string $key, ValueReader $reader, array $source): array
    {
        $parameter = ($this->parameters[0] ?? null);

        if (is_null($parameter)) {
            $template = 'Factory "%s" has no parameter to receive the source key "%s".';

            throw new UnmappableSource(message: sprintf($template, $this->factory->getName(), $key));
        }

        return array_key_exists($key, $source)
            ? $parameter->spread(value: $source[$key], reader: $reader)
            : [$parameter->defaultFor(key: $key)];
    }

    public function namedArguments(ValueReader $reader, array $source): array
    {
        $arguments = [];

        foreach ($this->parameters as $parameter) {
            $arguments[$parameter->name] = array_key_exists($parameter->key, $source)
                ? $parameter->resolve(value: $source[$parameter->key], reader: $reader)
                : $parameter->defaultFor(key: $parameter->key);
        }

        return $arguments;
    }

    public function takesWholeSource(): bool
    {
        return count($this->parameters) === 1;
    }
}
