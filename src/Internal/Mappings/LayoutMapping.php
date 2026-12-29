<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Mappings;

use TinyBlocks\Mapper\Internal\Context;
use TinyBlocks\Mapper\Internal\Mappings\Layout\LayoutCodec;
use TinyBlocks\Mapper\Internal\Mappings\Layout\LayoutEntries;
use TinyBlocks\Mapper\Internal\Metadata\ClassNames;
use TinyBlocks\Mapper\Internal\Source;
use TinyBlocks\Mapper\JsonColumn;
use TinyBlocks\Mapper\Mapping;
use TinyBlocks\Mapper\MappingContext;

final readonly class LayoutMapping implements Mapping
{
    private LayoutCodec $codec;

    /** @param array<string, JsonColumn|string> $paths */
    public function __construct(array $paths, public ?string $factory = null)
    {
        $this->codec = new LayoutCodec(
            paths: $paths,
            classes: static fn(string $type): ClassNames => ClassNames::builtInto(type: $type, factory: $factory)
        );
    }

    public function read(mixed $source, MappingContext $context): object
    {
        $engineContext = Context::cast(context: $context);
        $type = $engineContext->targetType();
        $factory = is_null($this->factory) ? null : $engineContext->factoryOf(type: $type, method: $this->factory);
        $entries = $source instanceof LayoutEntries ? $source->values : $this->codec->decode(
            row: Source::normalize(source: $source),
            context: $engineContext,
            defaulted: ($factory?->defaultedKeys() ?? [])
        );

        return is_null($factory)
            ? $engineContext->reflectionRead(type: $type, source: $entries)
            : $factory->fromEntries(entries: $entries);
    }

    public function write(object $subject, MappingContext $context): mixed
    {
        $engineContext = Context::cast(context: $context);
        $row = $this->codec->encode(context: $engineContext, instance: $subject);

        return $row === [] ? $engineContext->emptyObject() : $row;
    }
}
