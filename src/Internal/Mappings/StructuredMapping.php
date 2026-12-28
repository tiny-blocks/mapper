<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Source;
use TinyBlocks\Mapper\MappingContext;

final readonly class StructuredMapping implements CaseMapping
{
    public function read(mixed $source, MappingContext $context): object
    {
        $engineContext = Context::cast(context: $context);

        return $engineContext->reflectionRead(
            type: $engineContext->targetType(),
            source: Source::normalize(source: $source)
        );
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return Context::cast(context: $context)->reflectionWrite(subject: $subject);
    }

    public function readCase(string $type, Context $context, array $entries): object
    {
        return $context->reflectionRead(type: $type, source: $entries);
    }

    public function entriesIn(string $type, mixed $source, Context $context): array
    {
        return Source::normalize(source: $source);
    }
}
