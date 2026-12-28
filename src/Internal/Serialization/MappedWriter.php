<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Serialization;

use TinyBlocks\Mapper\Configuration;
use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Mapping;

final readonly class MappedWriter implements ObjectWriter
{
    public function __construct(private Engine $engine, private Mapping $mapping)
    {
    }

    public function write(object $subject, Configuration $configuration): mixed
    {
        return $this->mapping->write($subject, new Context(
            engine: $this->engine,
            targetType: $subject::class,
            configuration: $configuration
        ));
    }
}
