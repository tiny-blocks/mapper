<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use BackedEnum;
use DateTimeInterface;
use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use Traversable;
use UnitEnum;

final readonly class DescribedWriter implements ObjectWriter
{
    public function __construct(private ClassDescriptor $descriptor, private CollectionWriter $collections)
    {
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        $codecs = $this->descriptor->scalarCodecs;

        return match (true) {
            $subject instanceof DateTimeInterface             => $configuration->formatDate(date: $subject),
            $subject instanceof BackedEnum                    => $subject->value,
            $subject instanceof UnitEnum                      => $subject->name,
            $codecs === [] && $subject instanceof Traversable => $this->collections->write(
                values: $subject,
                configuration: $configuration
            ),
            default                                           => $codecs[0]->write(
                subject: $subject,
                configuration: $configuration
            )
        };
    }
}
