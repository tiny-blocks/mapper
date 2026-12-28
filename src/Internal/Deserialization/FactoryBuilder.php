<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

use function array_fill_keys;
use function array_first;
use function is_null;

final readonly class FactoryBuilder implements ObjectBuilder
{
    /** @param array<string, string> $keys */
    public function __construct(private array $keys, private Engine $engine, private ClassDescriptor $descriptor)
    {
    }

    public function fromValue(mixed $value): object
    {
        return $this->fromEntries(source: array_fill_keys($this->keys, $value));
    }

    public function fromEntries(array $source): object
    {
        $factory = $this->engine->factoryOf(type: $this->descriptor->type, method: $this->descriptor->factory);

        return is_null($this->descriptor->singleProperty)
            ? $factory->fromNames(entries: $source)
            : $factory->fromKey(key: array_first($this->keys), entries: $source);
    }
}
