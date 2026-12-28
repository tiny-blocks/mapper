<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\MappingContext;

final readonly class FactoryMapping implements CaseMapping, ValueMapping
{
    public function __construct(public string $method)
    {
    }

    public function read(mixed $source, MappingContext $context): object
    {
        $engineContext = Context::cast(context: $context);

        return $engineContext
            ->factoryOf(type: $engineContext->targetType(), method: $this->method)
            ->fromSource(source: $source);
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return Context::cast(context: $context)->serialize(subject: $subject);
    }

    public function readCase(string $type, Context $context, array $entries): object
    {
        return $context->factoryOf(type: $type, method: $this->method)->fromEntries(entries: $entries);
    }

    public function entriesIn(string $type, mixed $source, Context $context): ?array
    {
        return $context->factoryOf(type: $type, method: $this->method)->entriesIn(source: $source);
    }

    public function opensLists(string $type, Engine $engine): bool
    {
        return $engine->factoryOf(type: $type, method: $this->method)->opensLists();
    }
}
