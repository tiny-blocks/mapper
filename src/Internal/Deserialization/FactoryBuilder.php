<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

use function array_fill_keys;
use function is_null;

final readonly class FactoryBuilder implements ObjectBuilder
{
    public function __construct(
        private array $keys,
        private Engine $engine,
        private string $method,
        private ClassDescriptor $descriptor
    ) {
    }

    public function fromValue(mixed $value): object
    {
        return $this->fromEntries(source: array_fill_keys($this->keys, $value));
    }

    public function fromEntries(array $source): object
    {
        $factory = $this->engine->factoryOf(type: $this->descriptor->type, method: $this->method);
        $property = $this->descriptor->singleProperty;

        return is_null($property)
            ? $factory->fromNames(entries: $source)
            : $factory->fromKey(key: $this->keys[$property->name], entries: $source);
    }
}
