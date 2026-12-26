<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;

final readonly class WrittenForms
{
    public function __construct(private KeyPolicy $keyPolicy, private SourceKeys $sourceKeys)
    {
    }

    public function entriesOf(array $source, ClassDescriptor $descriptor): array
    {
        $keys = $this->sourceKeys->of(descriptor: $descriptor);

        foreach ($keys as $key) {
            if (array_key_exists($key, $source)) {
                return $source;
            }
        }

        if ($source === [] && $descriptor->isOptional()) {
            return [];
        }

        return $descriptor->form->enclose(
            key: $this->sourceKeys->firstOf(descriptor: $descriptor),
            type: $descriptor->type,
            source: $source,
            keyPolicy: $this->keyPolicy
        );
    }
}
