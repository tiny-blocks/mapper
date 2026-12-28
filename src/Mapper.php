<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

use TinyBlocks\Mapper\Exceptions\InvalidSubtypeCase;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\Json;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Mappings\SubtypeMapping;

/**
 * Maps objects to and from arrays and JSON without coupling the mapped class to the library.
 *
 * <p>An immutable builder: {@see Mapper::create()} starts an empty mapper, and each <code>with*</code> method
 * returns a configured copy. A single internal engine backs this facade and the {@see MappableBehavior}
 * trait. Fulfills the {@see Serializer} and {@see Deserializer} service contracts.</p>
 */
final readonly class Mapper implements Serializer, Deserializer
{
    private Engine $engine;

    private function __construct(
        private array $mappings,
        private KeyPolicy $keyPolicy,
        private InvalidValues $invalidValues,
        private NamingStrategy $namingStrategy
    ) {
        $this->engine = Engine::for(
            mappings: $this->mappings,
            strategy: $this->namingStrategy,
            keyPolicy: $this->keyPolicy,
            invalidValues: $this->invalidValues
        );
    }

    /**
     * Creates an empty mapper with identity naming, lenient about unknown and missing keys.
     *
     * @return Mapper The new instance.
     */
    public static function create(): Mapper
    {
        return new Mapper(
            mappings: [],
            keyPolicy: KeyPolicy::lenient(),
            invalidValues: InvalidValues::FORWARD,
            namingStrategy: Identity::create()
        );
    }

    public function toJson(object $source, ?Configuration $configuration = null): string
    {
        return Json::encode(value: $this->toArray(source: $source, configuration: $configuration));
    }

    public function toArray(object $source, ?Configuration $configuration = null): array
    {
        $written = $this->engine->write(value: $source, configuration: $configuration);

        return is_array($written) ? $written : [$written];
    }

    public function toObject(string $type, string|iterable $source): object
    {
        return $this->engine->read(type: $type, source: $source);
    }

    /**
     * Tells whether a registered mapping applies to the type.
     *
     * <p>Use it to add a mapping of your own to a mapper that you receive, without replacing the one it has.</p>
     *
     * @param class-string $type The type to look up.
     * @return bool True when a mapping is registered for the type, or for one that it extends or implements.
     */
    public function hasMapping(string $type): bool
    {
        return !is_null($this->engine->registry()->find(type: $type));
    }

    /**
     * Returns a copy using the given naming strategy.
     *
     * @param NamingStrategy $namingStrategy The strategy to apply.
     * @return Mapper The new instance.
     */
    public function withNaming(NamingStrategy $namingStrategy): Mapper
    {
        return new Mapper(
            mappings: $this->mappings,
            keyPolicy: $this->keyPolicy,
            invalidValues: $this->invalidValues,
            namingStrategy: $namingStrategy
        );
    }

    /**
     * Returns a copy with the given mapping registered for the type.
     *
     * <p>The mapping also applies to the classes that extend or implement the type. The mapping of the exact class
     * wins. Between two registered parents of a class, the one registered first wins, even when the other is
     * closer.</p>
     *
     * @param class-string $type The type the mapping applies to.
     * @param Mapping $mapping The mapping, built from {@see Codec}, {@see FactoryMethod}, {@see Structured},
     *                         {@see Subtype}, {@see Layout}, or a custom {@see Mapping}.
     * @return Mapper The new instance.
     * @throws InvalidSubtypeCase If a {@see Subtype} has a class that does not extend or implement the type.
     */
    public function withMapping(string $type, Mapping $mapping): Mapper
    {
        if ($mapping instanceof SubtypeMapping) {
            $mapping->ensureCasesAreSubtypesOf(root: $type);
        }

        $mappings = $this->mappings;
        $mappings[$type] = $mapping;

        return new Mapper(
            mappings: $mappings,
            keyPolicy: $this->keyPolicy,
            invalidValues: $this->invalidValues,
            namingStrategy: $this->namingStrategy
        );
    }

    public function toJsonOrNull(?object $source, ?Configuration $configuration = null): ?string
    {
        return is_null($source) ? null : $this->toJson(source: $source, configuration: $configuration);
    }

    public function toProperties(string $type, array $paths, string|iterable $source): array
    {
        return $this->engine->arguments(type: $type, paths: $paths, source: $source);
    }

    public function toArrayOrNull(?object $source, ?Configuration $configuration = null): ?array
    {
        return is_null($source) ? null : $this->toArray(source: $source, configuration: $configuration);
    }

    public function toObjectOrNull(string $type, string|iterable|null $source): ?object
    {
        return is_null($source) ? null : $this->toObject(type: $type, source: $source);
    }

    /**
     * Returns a copy that refuses a source without the key of a required property, instead of leaving it uninitialized.
     *
     * <p>A property is required when neither its promoted constructor parameter nor its declaration has a default.</p>
     *
     * @return Mapper The new instance.
     */
    public function rejectingMissingKeys(): Mapper
    {
        return new Mapper(
            mappings: $this->mappings,
            keyPolicy: $this->keyPolicy->rejectingMissing(),
            invalidValues: $this->invalidValues,
            namingStrategy: $this->namingStrategy
        );
    }

    /**
     * Returns a copy that fails on source keys matching no property, instead of ignoring them.
     *
     * <p>A key read by a parameter of the factory of the type is also known, whether the factory is declared by
     * {@see Factory} or registered by {@see FactoryMethod}.</p>
     *
     * @return Mapper The new instance.
     */
    public function rejectingUnknownKeys(): Mapper
    {
        return new Mapper(
            mappings: $this->mappings,
            keyPolicy: $this->keyPolicy->rejectingUnknown(),
            invalidValues: $this->invalidValues,
            namingStrategy: $this->namingStrategy
        );
    }

    /**
     * Returns a copy that turns an exception of the consumer's code into <code>UnmappableSource</code> on a read.
     *
     * <p>That code is a factory, a decode method, a mapping, {@see IterableMappable::createFrom()}, or the set hook of
     * a property. Without this option its exception reaches the caller unchanged. The message starts with the place of
     * the value, and the chain of previous exceptions has the original one. An <code>Error</code> is not turned, except
     * the <code>TypeError</code> and the <code>ValueError</code> that every mapper turns.</p>
     *
     * @return Mapper The new instance.
     */
    public function rejectingInvalidValues(): Mapper
    {
        return new Mapper(
            mappings: $this->mappings,
            keyPolicy: $this->keyPolicy,
            invalidValues: InvalidValues::REJECT,
            namingStrategy: $this->namingStrategy
        );
    }
}
