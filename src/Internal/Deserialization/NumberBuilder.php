<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use BcMath\Number;
use TinyBlocks\Mapper\Internal\KeyPolicy;
use TinyBlocks\Mapper\Internal\MissingKeys;

use function array_key_exists;

final readonly class NumberBuilder implements ObjectBuilder
{
    /** @param array<string, string> $keys */
    public function __construct(private array $keys, private string $type, private KeyPolicy $keyPolicy)
    {
    }

    public function fromValue(mixed $value): object
    {
        return new Number($value);
    }

    public function fromEntries(array $source): object
    {
        $key = $this->keys['value'];

        if (!array_key_exists($key, $source)) {
            MissingKeys::REJECT->report(key: $key, type: $this->type);
        }

        $this->keyPolicy->unknownKeys->report(keys: $this->keys, type: $this->type, source: $source);

        return new Number($source[$key]);
    }
}
