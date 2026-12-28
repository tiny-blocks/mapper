<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use DateException;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\ReceivedValue;
use Uri\UriException;
use ValueError;

use function sprintf;

final readonly class NativeTextBuilder implements ObjectBuilder
{
    public function __construct(private string $type, private ObjectBuilder $builder)
    {
    }

    public function fromValue(mixed $value): object
    {
        $type = $this->type;

        try {
            return new $type($value);
        } catch (DateException | UriException | ValueError) {
            $template = 'Cannot build %s from "%s".';

            throw new UnmappableSource(
                message: sprintf($template, $type, new ReceivedValue(value: $value)->toString())
            );
        }
    }

    public function fromEntries(array $source): object
    {
        return $this->builder->fromEntries(source: $source);
    }
}
