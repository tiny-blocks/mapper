<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;

final readonly class ValueWriter
{
    private CollectionWriter $collections;

    public function __construct(
        private Engine $engine,
        private MappingRegistry $registry,
        private SourceKeys $sourceKeys
    ) {
        $this->collections = new CollectionWriter(valueWriter: $this);
    }

    public function write(mixed $value, Configuration $configuration): mixed
    {
        if (is_object($value)) {
            $mapping = $this->registry->find(type: $value::class);

            return is_null($mapping)
                ? $this->serialize(subject: $value, configuration: $configuration)
                : $mapping->write(subject: $value, context: new Context(
                    engine: $this->engine,
                    targetType: $value::class,
                    configuration: $configuration
                ));
        }

        return is_array($value) ? $this->collections->write(values: $value, configuration: $configuration) : $value;
    }

    public function serialize(object $subject, Configuration $configuration): mixed
    {
        $descriptor = Descriptors::of(type: $subject::class);

        return match ($descriptor->kind) {
            Kind::OBJECT       => $this->reflectionWrite(
                subject: $subject,
                descriptor: $descriptor,
                configuration: $configuration
            ),
            Kind::WRAPPER      => $this->write(
                value: $descriptor->singleProperty->valueOf(instance: $subject),
                configuration: $configuration
            ),
            Kind::PURE_ENUM    => $descriptor->declaredProperties['name']->valueOf(instance: $subject),
            Kind::DATE_TIME    => $configuration->formatDate(date: $subject),
            Kind::BACKED_ENUM  => $descriptor->declaredProperties['value']->valueOf(instance: $subject),
            Kind::TRAVERSABLE  => $this->collections->write(values: $subject, configuration: $configuration),
            Kind::SCALAR_CODEC => $subject->{$descriptor->scalarCodecs[0]->encode}()
        };
    }

    public function reflectionWrite(object $subject, ClassDescriptor $descriptor, Configuration $configuration): array
    {
        $values = [];
        $keys = $this->sourceKeys->of(descriptor: $descriptor);

        foreach ($configuration->retainFields(fields: $descriptor->declaredProperties) as $name => $property) {
            $values[$keys[$name]] = $property->valueOf(instance: $subject);
        }

        if ($configuration->omitsNulls()) {
            $values = array_filter($values, static fn(mixed $value): bool => !is_null($value));
        }

        foreach ($values as $key => $value) {
            if (!is_scalar($value)) {
                $values[$key] = $this->write(value: $value, configuration: $configuration);
            }
        }

        return $values;
    }
}
