<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\NullResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\TypeResolver;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Source;

use function is_array;
use function is_null;
use function is_object;
use function is_string;

final class ValueReader
{
    /** @var array<string, ObjectBuilder> */
    private array $builders = [];

    /** @var array<string, TypeResolver> */
    private array $resolvers = [];

    public function __construct(private readonly Engine $engine, public readonly InvalidValues $invalidValues)
    {
    }

    public function read(string $type, mixed $source): object
    {
        $descriptor = Descriptors::of(type: $type);
        $isDecoded = is_array($source) || $descriptor->kind === Kind::SCALAR_CODEC;
        $entries = $isDecoded ? $source : Source::normalize(source: $source);
        $isOpened = is_array($entries) && $descriptor->kind->hasScalarForm();

        return $this->resolve(type: $type, value: $isOpened ? $descriptor->open(source: $entries) : $entries);
    }

    public function resolve(string $type, mixed $value): object
    {
        if (is_object($value) && $value instanceof $type) {
            return $value;
        }

        if (is_null($value)) {
            return new NullResolver(reader: $this, registry: $this->engine->registry())->resolve(type: $type);
        }

        $resolver = $this->resolvers[$type] ??= $this->engine->resolverOf(type: $type);

        $instance = $resolver->resolve(value: $value);

        return $instance instanceof $type
            ? $instance
            : throw Refusal::ofType(type: $type)->ofUnrelated(instance: $instance);
    }

    public function builderOf(string $type): ObjectBuilder
    {
        return $this->builders[$type] ??= new ObjectBuilders(engine: $this->engine, valueReader: $this)->of(
            descriptor: Descriptors::of(type: $type)
        );
    }

    public function resolveElement(string $type, mixed $element): object
    {
        $isDocument = is_string($element) && !Descriptors::of(type: $type)->kind->hasScalarForm();

        return $isDocument
            ? $this->engine->read(type: $type, source: $element)
            : $this->resolve(type: $type, value: $element);
    }
}
