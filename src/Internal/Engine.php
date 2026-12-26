<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Identity;
use TinyBlocks\Mapper\Internal\Deserialization\FactoryInvoker;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Mappings\Layout\LayoutCodec;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Mappings\SubtypeMapping;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\Internal\Serialization\ValueWriter;
use TinyBlocks\Mapper\NamingStrategy;
use TypeError;
use ValueError;

final class Engine
{
    private static ?Engine $identity = null;

    private array $layouts = [];

    private readonly MappingRegistry $registry;

    private readonly SourceKeys $sourceKeys;

    private readonly ValueReader $valueReader;

    private readonly ValueWriter $valueWriter;

    private readonly FactoryInvoker $factoryInvoker;

    public function __construct(
        array $mappings,
        private readonly NamingStrategy $strategy,
        private readonly KeyPolicy $keyPolicy
    ) {
        foreach ($mappings as $registeredType => $mapping) {
            if ($mapping instanceof SubtypeMapping) {
                $mapping->ensureCasesAreSubtypesOf(root: $registeredType);
            }
        }

        $this->registry = new MappingRegistry(mappings: $mappings);
        $this->sourceKeys = new SourceKeys(naming: $this->strategy);
        $this->valueReader = new ValueReader(
            engine: $this,
            registry: $this->registry,
            keyPolicy: $this->keyPolicy,
            sourceKeys: $this->sourceKeys
        );
        $this->valueWriter = new ValueWriter(
            engine: $this,
            registry: $this->registry,
            sourceKeys: $this->sourceKeys
        );
        $this->factoryInvoker = new FactoryInvoker(
            naming: $this->strategy,
            keyPolicy: $this->keyPolicy,
            sourceKeys: $this->sourceKeys,
            valueReader: $this->valueReader
        );
    }

    public static function for(array $mappings, NamingStrategy $strategy, KeyPolicy $keyPolicy): Engine
    {
        $isIdentity = $mappings === [] && $strategy instanceof Identity && $keyPolicy->isLenient();

        return $isIdentity
            ? Engine::identity()
            : new Engine(mappings: $mappings, strategy: $strategy, keyPolicy: $keyPolicy);
    }

    public static function identity(): Engine
    {
        return Engine::$identity ??= new Engine(
            mappings: [],
            strategy: Identity::create(),
            keyPolicy: KeyPolicy::lenient()
        );
    }

    public function read(string $type, mixed $source): object
    {
        $mapping = $this->registry->find(type: $type);

        try {
            return is_null($mapping)
                ? $this->valueReader->read(type: $type, source: $source)
                : $mapping->read(source: $source, context: Context::reading(type: $type, engine: $this));
        } catch (TypeError | ValueError $failure) {
            throw Refusal::ofType(type: $type)->causedBy(failure: $failure);
        }
    }

    public function write(mixed $value, Configuration $configuration): mixed
    {
        return $this->valueWriter->write(value: $value, configuration: $configuration);
    }

    public function registry(): MappingRegistry
    {
        return $this->registry;
    }

    public function strategy(): NamingStrategy
    {
        return $this->strategy;
    }

    public function arguments(string $type, array $paths, mixed $source): array
    {
        $layout = $this->layouts[serialize($paths)] ??= new LayoutCodec(paths: $paths);

        return $layout->arguments(
            row: Source::normalize(source: $source),
            context: Context::reading(type: $type, engine: $this),
            valueReader: $this->valueReader
        );
    }

    public function keyPolicy(): KeyPolicy
    {
        return $this->keyPolicy;
    }

    public function serialize(object $subject, Configuration $configuration): mixed
    {
        return $this->valueWriter->serialize(subject: $subject, configuration: $configuration);
    }

    public function sourceKeys(string $type): array
    {
        return $this->sourceKeys->of(descriptor: Descriptors::of(type: $type));
    }

    public function factoryRead(string $type, string $method, mixed $source): object
    {
        return $this->factoryInvoker->invoke(type: $type, method: $method, source: $source);
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public function reflectionRead(string $type, array $source): object
    {
        return $this->valueReader->reflectionRead(type: $type, source: $source);
    }

    public function reflectionWrite(object $subject, ?Configuration $configuration): array
    {
        return $this->valueWriter->reflectionWrite(
            subject: $subject,
            descriptor: Descriptors::of(type: $subject::class),
            configuration: ($configuration ?? Configuration::default())
        );
    }
}
