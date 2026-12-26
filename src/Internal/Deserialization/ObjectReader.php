<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Source;

final readonly class ObjectReader
{
    public function __construct(
        private ObjectBuilders $builders,
        private CollectionReader $collections,
        private WrittenForms $writtenForms
    ) {
    }

    public function read(mixed $source, ClassDescriptor $descriptor): object
    {
        $entries = is_array($source) ? $source : Source::normalize(source: $source);

        if ($descriptor->isCollection()) {
            return $this->collections->read(source: $entries, descriptor: $descriptor);
        }

        return $this->builders->of(descriptor: $descriptor)->fromEntries(
            source: $descriptor->kind === Kind::OBJECT
                ? $entries
                : $this->writtenForms->entriesOf(source: $entries, descriptor: $descriptor),
            descriptor: $descriptor
        );
    }
}
