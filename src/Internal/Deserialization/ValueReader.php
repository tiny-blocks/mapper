<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\DateTimeResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\EnumResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\ScalarCodecResolver;
use TinyBlocks\Mapper\Internal\Deserialization\Resolvers\WrapperResolver;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;

final readonly class ValueReader
{
    private EnumResolver $enums;

    private DateTimeResolver $dates;

    private ScalarCodecResolver $codecs;

    private ObjectReader $objects;

    private Hydrator $hydrator;

    private WrapperResolver $wrappers;

    public function __construct(
        private Engine $engine,
        private MappingRegistry $registry,
        KeyPolicy $keyPolicy,
        SourceKeys $sourceKeys
    ) {
        $this->enums = new EnumResolver();
        $this->dates = new DateTimeResolver();
        $this->codecs = new ScalarCodecResolver();
        $this->hydrator = new Hydrator(keyPolicy: $keyPolicy, sourceKeys: $sourceKeys, valueReader: $this);
        $this->wrappers = new WrapperResolver(reader: $this);
        $this->objects = new ObjectReader(
            hydrator: $this->hydrator,
            collections: new CollectionReader(elementReader: new ElementReader(engine: $engine, valueReader: $this))
        );
    }

    public function read(string $type, mixed $source): object
    {
        $descriptor = Descriptors::of(type: $type);

        return $descriptor->scalarCodecs === []
            ? $this->objects->read(source: $source, descriptor: $descriptor)
            : $this->resolve(type: $type, value: $source);
    }

    public function resolve(string $type, mixed $value): object
    {
        if ($value instanceof $type) {
            return $value;
        }

        if (is_null($value)) {
            $template = 'Cannot resolve %s from null.';

            throw new UnmappableSource(message: sprintf($template, $type));
        }

        if (!is_null($this->registry->find(type: $type))) {
            return $this->engine->read(type: $type, source: $value);
        }

        $descriptor = Descriptors::of(type: $type);

        return match ($descriptor->kind) {
            Kind::PURE_ENUM, Kind::BACKED_ENUM => $this->enums->resolve(value: $value, descriptor: $descriptor),
            Kind::DATE_TIME                    => $this->dates->resolve(value: $value, descriptor: $descriptor),
            Kind::SCALAR_CODEC                 => $this->codecs->resolve(value: $value, descriptor: $descriptor),
            default                            => is_iterable($value)
                ? $this->objects->read(source: $value, descriptor: $descriptor)
                : $this->wrappers->resolve(value: $value, descriptor: $descriptor)
        };
    }

    /**
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public function reflectionRead(string $type, array $source): object
    {
        return $this->hydrator->build(source: $source, descriptor: Descriptors::of(type: $type));
    }
}
