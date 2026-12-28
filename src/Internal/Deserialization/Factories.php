<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use ReflectionMethod;
use ReflectionParameter;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;

use function array_map;
use function count;
use function is_null;

final class Factories
{
    /** @var array<string, array<string, TypeFactory>> */
    private array $factories = [];

    public function __construct(private readonly Engine $engine, private readonly SourceKeys $sourceKeys)
    {
    }

    public function of(string $type, string $method): TypeFactory
    {
        $known = ($this->factories[$type][$method] ?? null);

        if (!is_null($known)) {
            return $known;
        }

        $naming = $this->engine->strategy();
        $factory = new ReflectionMethod(objectOrMethod: $type, method: $method);
        $parameters = array_map(
            static fn(ReflectionParameter $parameter): FactoryParameter => FactoryParameter::of(
                naming: $naming,
                parameter: $parameter
            ),
            $factory->getParameters()
        );
        $owner = Descriptors::of(type: $type);

        return $this->factories[$type][$method] = new TypeFactory(
            call: new FactoryCall(type: $type, factory: $factory, invalidValues: $this->engine->invalidValues()),
            sole: count($parameters) === 1 && $parameters[0]->type->className() !== $type
                ? SoleParameter::of(
                    owner: $owner,
                    engine: $this->engine,
                    parameter: $parameters[0],
                    sourceKeys: $this->sourceKeys
                )
                : null,
            reader: $this->engine->valueReader(),
            keyPolicy: $this->engine->keyPolicy(),
            parameters: $parameters,
            propertyKeys: $this->sourceKeys->of(descriptor: $owner)
        );
    }
}
