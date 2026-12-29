<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal;

use ArrayObject;
use Exception;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Identity;
use TinyBlocks\Mapper\Internal\Deserialization\Factories;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\CircularResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\TypeResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\TypeResolvers;
use TinyBlocks\Mapper\Internal\Deserialization\ScalarRoute;
use TinyBlocks\Mapper\Internal\Deserialization\TypeFactory;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Mappings\Layout\LayoutCodec;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Mappings\ValueMapping;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Internal\Serialization\GuardedWriter;
use TinyBlocks\Mapper\Internal\Serialization\MappedWriter;
use TinyBlocks\Mapper\Internal\Serialization\ObjectWriter;
use TinyBlocks\Mapper\Internal\Serialization\ValueWriter;
use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\NamingStrategy;
use TypeError;
use ValueError;

final class Engine
{
    private static ?Engine $identity = null;

    /** @var array<string, LayoutCodec> */
    private array $layouts = [];

    private ?Factories $factories = null;

    private ?Configuration $defaults = null;

    private readonly SourceKeys $sourceKeys;

    private ?ValueReader $valueReader = null;

    private ?ValueWriter $valueWriter = null;

    private readonly MappingRegistry $registry;

    public function __construct(
        array $mappings,
        private readonly NamingStrategy $strategy,
        private readonly KeyPolicy $keyPolicy,
        private readonly InvalidValues $invalidValues
    ) {
        $this->registry = new MappingRegistry(mappings: $mappings);
        $this->sourceKeys = new SourceKeys(naming: $this->strategy);
    }

    public static function for(
        array $mappings,
        NamingStrategy $strategy,
        KeyPolicy $keyPolicy,
        InvalidValues $invalidValues
    ): Engine {
        $isIdentity = $mappings === []
            && $strategy instanceof Identity
            && $keyPolicy->isLenient()
            && $invalidValues->areForwarded();

        return $isIdentity
            ? Engine::identity()
            : new Engine(
                mappings: $mappings,
                strategy: $strategy,
                keyPolicy: $keyPolicy,
                invalidValues: $invalidValues
            );
    }

    public static function identity(): Engine
    {
        return Engine::$identity ??= new Engine(
            mappings: [],
            strategy: Identity::create(),
            keyPolicy: KeyPolicy::lenient(),
            invalidValues: InvalidValues::FORWARD
        );
    }

    public function read(string $type, mixed $source): object
    {
        $mapping = $this->registry->find(type: $type);
        $isOpened = $mapping instanceof ValueMapping
            && is_array($source)
            && ValueForm::encloses(source: $source)
            && $mapping->opensLists(type: $type, engine: $this);

        $instance = $this->readNested(type: $type, source: $isOpened ? $source[0] : $source);

        return $instance instanceof $type
            ? $instance
            : throw Refusal::ofType(type: $type)->ofUnrelated(instance: $instance);
    }

    public function write(mixed $value, ?Configuration $configuration): mixed
    {
        return $this->valueWriter()->write(
            value: $value,
            configuration: ($configuration ?? $this->defaults())
        );
    }

    public function defaults(): Configuration
    {
        return $this->defaults ??= Configuration::default();
    }

    public function document(object $source, ?Configuration $configuration): array|ArrayObject
    {
        $written = $this->write(value: $source, configuration: $configuration);
        $isDocument = is_array($written)
            || ($written instanceof ArrayObject && $configuration?->preservesEmptyObjects() === true);

        return $isDocument ? $written : [$written];
    }

    public function registry(): MappingRegistry
    {
        return $this->registry;
    }

    public function strategy(): NamingStrategy
    {
        return $this->strategy;
    }

    public function writerOf(string $type): ObjectWriter
    {
        $mapping = $this->registry->find(type: $type);
        $writer = is_null($mapping)
            ? $this->valueWriter()->describedBy(type: $type)
            : new MappedWriter(engine: $this, mapping: $mapping);
        $isAcyclic = is_null($mapping)
            ? Descriptors::of(type: $type)->isAcyclic()
            : $this->registry->mapsToScalar(type: $type);

        return $isAcyclic ? $writer : new GuardedWriter(writer: $writer);
    }

    /** @param array<string, JsonColumn|string> $paths */
    public function arguments(string $type, array $paths, mixed $source): array
    {
        $layout = $this->layouts[serialize($paths)] ??= new LayoutCodec(
            paths: $paths,
            classes: ClassNames::ofProperties(...)
        );

        return $layout->arguments(
            row: Source::normalize(source: $source),
            context: Context::reading(type: $type, engine: $this),
            valueReader: $this->valueReader()
        );
    }

    public function factoryOf(string $type, string $method): TypeFactory
    {
        $this->factories ??= new Factories(engine: $this, sourceKeys: $this->sourceKeys);

        return $this->factories->of(type: $type, method: $method);
    }

    public function keyPolicy(): KeyPolicy
    {
        return $this->keyPolicy;
    }

    public function serialize(object $subject, Configuration $configuration): mixed
    {
        return $this->valueWriter()->describedBy(type: $subject::class)->write(
            subject: $subject,
            configuration: $configuration
        );
    }

    public function readNested(string $type, mixed $source): object
    {
        $mapping = $this->registry->find(type: $type);

        try {
            return is_null($mapping)
                ? $this->valueReader()->read(type: $type, source: $source)
                : $mapping->read($source, Context::reading(type: $type, engine: $this));
        } catch (TypeError | ValueError $failure) {
            throw Refusal::ofType(type: $type)->causedBy(failure: $failure);
        } catch (Exception $failure) {
            throw is_null($mapping)
                ? $failure
                : $this->invalidValues->failureOf(refusal: Refusal::ofType(type: $type), failure: $failure);
        }
    }

    public function resolverOf(string $type): TypeResolver
    {
        $resolver = new TypeResolvers(engine: $this)->of(type: $type);
        $route = new ScalarRoute(registry: $this->registry);

        return $route->isCircular($type) ? new CircularResolver(type: $type, resolver: $resolver) : $resolver;
    }

    /** @return array<string, string> */
    public function sourceKeys(string $type): array
    {
        return $this->sourceKeys->of(descriptor: Descriptors::of(type: $type));
    }

    public function emptyFormOf(object $subject, ?Configuration $configuration): array|ArrayObject
    {
        $written = $configuration?->preservesEmptyObjects() === true
            ? $this->reflectionWrite(subject: $subject, configuration: $configuration)
            : [];

        return $written instanceof ArrayObject ? $written : [];
    }

    public function valueReader(): ValueReader
    {
        return $this->valueReader ??= new ValueReader(engine: $this, invalidValues: $this->invalidValues);
    }

    public function valueWriter(): ValueWriter
    {
        return $this->valueWriter ??= new ValueWriter(engine: $this);
    }

    public function invalidValues(): InvalidValues
    {
        return $this->invalidValues;
    }

    public function reflectionRead(string $type, array $source): object
    {
        return $this->valueReader()->builderOf(type: $type)->fromEntries(source: $source);
    }

    public function reflectionWrite(object $subject, ?Configuration $configuration): array|ArrayObject
    {
        return $this->valueWriter()->entriesOf(type: $subject::class)->write(
            subject: $subject,
            configuration: ($configuration ?? $this->defaults())
        );
    }

    public function __serialize(): array
    {
        return [
            'registry'      => $this->registry,
            'strategy'      => $this->strategy,
            'keyPolicy'     => $this->keyPolicy,
            'invalidValues' => $this->invalidValues
        ];
    }

    /**
     * @param array{
     *     registry: MappingRegistry,
     *     strategy: NamingStrategy,
     *     keyPolicy: KeyPolicy,
     *     invalidValues: InvalidValues
     * } $data
     */
    public function __unserialize(array $data): void
    {
        $this->registry = $data['registry'];
        $this->strategy = $data['strategy'];
        $this->keyPolicy = $data['keyPolicy'];
        $this->sourceKeys = new SourceKeys(naming: $this->strategy);
        $this->invalidValues = $data['invalidValues'];
    }
}
