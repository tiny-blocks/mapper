<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Engine;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;

use function array_any;
use function array_first;
use function array_key_exists;

final readonly class WrittenFormBuilder implements ObjectBuilder
{
    /** @param array<string, string> $keys */
    public function __construct(
        private array $keys,
        private Engine $engine,
        private ObjectBuilder $builder,
        private ClassDescriptor $descriptor
    ) {
    }

    public function fromValue(mixed $value): object
    {
        return $this->builder->fromValue(value: $value);
    }

    public function fromEntries(array $source): object
    {
        $isNamed = array_any($this->keys, static fn(string $key): bool => array_key_exists($key, $source));

        if ($isNamed || ($source === [] && $this->descriptor->isOptional())) {
            return $this->builder->fromEntries(source: $source);
        }

        $key = (array_first($this->keys) ?? '');
        $heldTypes = new HeldTypes(registry: $this->engine->registry());

        return $this->builder->fromEntries(
            source: $source !== [null] && $heldTypes->haveRule(descriptor: $this->descriptor)
                ? [$key => $source]
                : $this->descriptor->form->enclose(
                    key: $key,
                    type: $this->descriptor->type,
                    source: $source,
                    keyPolicy: $this->engine->keyPolicy()
                )
        );
    }
}
