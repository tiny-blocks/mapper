<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\Kind;

final readonly class DescribedWriter implements ObjectWriter
{
    public function __construct(private ClassDescriptor $descriptor, private CollectionWriter $collections)
    {
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        return match ($this->descriptor->kind) {
            Kind::DATE_TIME    => $configuration->formatDate(date: $subject),
            Kind::PURE_ENUM    => $this->descriptor->declaredProperties['name']->property->getValue($subject),
            Kind::BACKED_ENUM  => $this->descriptor->declaredProperties['value']->property->getValue($subject),
            Kind::SCALAR_CODEC => $this->descriptor->scalarCodecs[0]->write(
                subject: $subject,
                configuration: $configuration
            ),
            default            => $this->collections->write(values: $subject, configuration: $configuration)
        };
    }
}
