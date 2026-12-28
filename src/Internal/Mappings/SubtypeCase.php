<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;

final readonly class SubtypeCase implements Mapping
{
    public function __construct(public CaseMapping $rule, private SubtypeMapping $subtype)
    {
    }

    public function read(mixed $source, MappingContext $context): object
    {
        $engineContext = Context::cast(context: $context);
        $type = $engineContext->targetType();
        $entries = $this->rule->entriesIn(type: $type, source: $source, context: $engineContext);

        return is_null($entries) || !$this->subtype->isMarkedIn(entries: $entries)
            ? $this->rule->read(($entries ?? $source), $context)
            : $this->rule->readCase(
                type: $type,
                context: $engineContext,
                entries: $this->subtype->unmarked(type: $type, context: $engineContext, entries: $entries)
            );
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        return $this->subtype->write(subject: $subject, context: $context);
    }
}
