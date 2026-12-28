<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;

use function is_array;
use function is_object;

final class ValueWriter
{
    /** @var array<string, EntriesWriter> */
    private array $entries = [];

    /** @var array<string, ObjectWriter> */
    private array $writers = [];

    /** @var array<string, ObjectWriter> */
    private array $described = [];

    private readonly CollectionWriter $collections;

    public function __construct(private readonly Engine $engine)
    {
        $this->collections = new CollectionWriter(valueWriter: $this);
    }

    public function write(mixed $value, Configuration $configuration): mixed
    {
        if (is_object($value)) {
            $writer = $this->writers[$value::class] ??= $this->engine->writerOf(type: $value::class);

            return $writer->write(subject: $value, configuration: $configuration);
        }

        return is_array($value) ? $this->collections->write(values: $value, configuration: $configuration) : $value;
    }

    public function entriesOf(string $type): EntriesWriter
    {
        $descriptor = Descriptors::of(type: $type);

        return $this->entries[$type] ??= new EntriesWriter(
            keys: $this->engine->sourceKeys(type: $type),
            writer: $this,
            properties: $descriptor->writtenProperties(),
            dynamicProperties: $descriptor->dynamicProperties
        );
    }

    public function describedBy(string $type): ObjectWriter
    {
        $descriptor = Descriptors::of(type: $type);

        return $this->described[$type] ??= match ($descriptor->kind) {
            Kind::NUMBER,
            Kind::OBJECT      => $this->entriesOf(type: $type),
            Kind::WRAPPER     => $descriptor->writtenProperties() === []
                ? $this->entriesOf(type: $type)
                : new WrapperWriter(
                    writer: $this,
                    property: $descriptor->singleProperty,
                    descriptor: $descriptor
                ),
            Kind::NATIVE_TEXT => new NativeTextWriter(),
            default           => new DescribedWriter(descriptor: $descriptor, collections: $this->collections)
        };
    }
}
