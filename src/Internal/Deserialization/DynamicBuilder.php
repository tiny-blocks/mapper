<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Metadata\DynamicProperties;

use function array_diff_key;
use function array_flip;

final readonly class DynamicBuilder implements ObjectBuilder
{
    /** @param array<string, string> $keys */
    public function __construct(
        private array $keys,
        private ObjectBuilder $builder,
        private DynamicProperties $dynamicProperties
    ) {
    }

    public function fromValue(mixed $value): object
    {
        return $this->builder->fromValue(value: $value);
    }

    public function fromEntries(array $source): object
    {
        $dynamic = $this->dynamicProperties->among(entries: array_diff_key($source, array_flip($this->keys)));
        $instance = $this->builder->fromEntries(source: array_diff_key($source, $dynamic));

        foreach ($dynamic as $name => $value) {
            $instance->{$name} = $value;
        }

        return $instance;
    }
}
