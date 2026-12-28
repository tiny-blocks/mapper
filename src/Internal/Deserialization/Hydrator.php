<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use Exception;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TypeError;
use ValueError;

use function array_fill_keys;
use function array_key_exists;
use function gettype;

final readonly class Hydrator implements ObjectBuilder
{
    /**
     * @param array<string, string> $keys
     * @param array<string, DeclaredProperty> $properties
     */
    public function __construct(
        private array $keys,
        private KeyPolicy $keyPolicy,
        private ClassDescriptor $descriptor,
        private array $properties,
        private ValueReader $valueReader
    ) {
    }

    public function fromValue(mixed $value): object
    {
        return $this->fromEntries(source: array_fill_keys($this->keys, $value));
    }

    public function fromEntries(array $source): object
    {
        $instance = $this->descriptor->newInstance();

        foreach ($this->properties as $name => $property) {
            $key = $this->keys[$name];

            if (!array_key_exists($key, $source)) {
                $this->keyPolicy->complete(
                    key: $key,
                    instance: $instance,
                    property: $property,
                    descriptor: $this->descriptor
                );
                continue;
            }

            $value = $source[$key];

            try {
                $property->property->setValue($instance, match (isset($property->converted[gettype($value)])) {
                    true  => $property->type->resolve(value: $value, reader: $this->valueReader),
                    false => $value
                });
            } catch (Exception | TypeError | ValueError $failure) {
                throw $property->failureOf(failure: $failure, invalidValues: $this->valueReader->invalidValues);
            }
        }

        $this->keyPolicy->unknownKeys->report(keys: $this->keys, type: $this->descriptor->type, source: $source);

        return $instance;
    }
}
