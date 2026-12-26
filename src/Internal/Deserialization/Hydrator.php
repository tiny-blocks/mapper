<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\SourceKeys;

final readonly class Hydrator implements ObjectBuilder
{
    public function __construct(
        private KeyPolicy $keyPolicy,
        private SourceKeys $sourceKeys,
        private ValueReader $valueReader
    ) {
    }

    public function fromValue(mixed $value, ClassDescriptor $descriptor): object
    {
        $instance = $descriptor->newInstance();
        $descriptor->singleProperty->assign(value: $value, reader: $this->valueReader, instance: $instance);

        return $instance;
    }

    public function fromEntries(array $source, ClassDescriptor $descriptor): object
    {
        $keys = $this->sourceKeys->of(descriptor: $descriptor);
        $instance = $descriptor->newInstance();

        foreach ($descriptor->hydratedProperties as $name => $property) {
            $key = $keys[$name];

            if (array_key_exists($key, $source)) {
                $property->assign(value: $source[$key], reader: $this->valueReader, instance: $instance);
                continue;
            }

            if ($property->isOptional()) {
                $property->complete(instance: $instance);
                continue;
            }

            $this->keyPolicy->missingKeysOf(kind: $descriptor->kind)->report(key: $key, type: $descriptor->type);
        }

        $this->keyPolicy->unknownKeys->report(keys: $keys, type: $descriptor->type, source: $source);

        return $instance;
    }
}
