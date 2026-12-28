<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Internal\Engine;

final readonly class MappedResolver implements TypeResolver
{
    public function __construct(private string $type, private Engine $engine)
    {
    }

    public function resolve(mixed $value): object
    {
        return $this->engine->readNested(type: $this->type, source: $value);
    }
}
