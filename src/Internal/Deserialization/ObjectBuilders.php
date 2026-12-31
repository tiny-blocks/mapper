<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

use function is_null;

final readonly class ObjectBuilders
{
    public function __construct(private Engine $engine, private ValueReader $valueReader)
    {
    }

    public function of(ClassDescriptor $descriptor): ObjectBuilder
    {
        $type = $descriptor->type;
        $keys = $this->engine->sourceKeys(type: $type);

        if (!is_null($descriptor->factory)) {
            return new FactoryBuilder(
                keys: $keys,
                engine: $this->engine,
                method: $descriptor->factory,
                descriptor: $descriptor
            );
        }

        $keyPolicy = $this->engine->keyPolicy();
        $hydrator = new Hydrator(
            keys: $keys,
            keyPolicy: $keyPolicy,
            descriptor: $descriptor,
            properties: $descriptor->hydratedProperties(),
            valueReader: $this->valueReader
        );

        return match (true) {
            !is_null($descriptor->dynamicProperties) => new DynamicBuilder(
                keys: $keys,
                builder: $hydrator,
                dynamicProperties: $descriptor->dynamicProperties
            ),
            $descriptor->kind->isNumber()            => new NumberBuilder(
                keys: $keys,
                type: $type,
                keyPolicy: $keyPolicy
            ),
            $descriptor->kind->isNativeText()        => new NativeTextBuilder(type: $type, builder: $hydrator),
            default                                  => $hydrator
        };
    }

    public function openedBy(ClassDescriptor $descriptor): ObjectBuilder
    {
        $builder = $this->of(descriptor: $descriptor);

        return match (true) {
            $descriptor->isCollection()   => new CollectionBuilder(
                builder: $builder,
                descriptor: $descriptor,
                valueReader: $this->valueReader
            ),
            $descriptor->kind->isObject() => $builder,
            default                       => new WrittenFormBuilder(
                keys: $this->engine->sourceKeys(type: $descriptor->type),
                engine: $this->engine,
                builder: $builder,
                descriptor: $descriptor
            )
        };
    }
}
