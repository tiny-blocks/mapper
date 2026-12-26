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
use TinyBlocks\Mapper\Internal\Source;

final readonly class ValueReader
{
    private EnumResolver $enums;

    private DateTimeResolver $dates;

    private ScalarCodecResolver $codecs;

    private ObjectReader $objects;

    private ObjectBuilders $builders;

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
        $this->builders = new ObjectBuilders(
            hydrator: new Hydrator(keyPolicy: $keyPolicy, sourceKeys: $sourceKeys, valueReader: $this),
            factories: new FactoryBuilder(
                naming: $engine->strategy(),
                keyPolicy: $keyPolicy,
                sourceKeys: $sourceKeys,
                valueReader: $this
            )
        );
        $this->wrappers = new WrapperResolver(builders: $this->builders);
        $this->objects = new ObjectReader(
            builders: $this->builders,
            collections: new CollectionReader(elementReader: new ElementReader(engine: $engine, valueReader: $this)),
            writtenForms: new WrittenForms(keyPolicy: $keyPolicy, sourceKeys: $sourceKeys)
        );
    }

    public function read(string $type, mixed $source): object
    {
        $descriptor = Descriptors::of(type: $type);

        if (!$descriptor->kind->hasScalarForm()) {
            return $this->objects->read(source: $source, descriptor: $descriptor);
        }

        $isDecoded = is_array($source) || $descriptor->kind !== Kind::SCALAR_CODEC;
        $value = $isDecoded ? $descriptor->open(source: Source::normalize(source: $source)) : $source;

        return is_array($value) && $descriptor->kind === Kind::WRAPPER
            ? $this->objects->read(source: $value, descriptor: $descriptor)
            : $this->resolve(type: $type, value: $value);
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
        $descriptor = Descriptors::of(type: $type);

        return $this->builders->of(descriptor: $descriptor)->fromEntries(source: $source, descriptor: $descriptor);
    }
}
