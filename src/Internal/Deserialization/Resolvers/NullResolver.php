<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\HeldTypes;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Mappings\MappingRegistry;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\TypeName;

use function is_null;
use function sprintf;

final readonly class NullResolver
{
    public function __construct(private ValueReader $reader, private MappingRegistry $registry)
    {
    }

    public function resolve(string $type): object
    {
        $heldTypes = new HeldTypes(registry: $this->registry);
        $descriptor = Descriptors::of(type: $type);

        if (!is_null($this->registry->find(type: $type)) || !$heldTypes->acceptNull(descriptor: $descriptor)) {
            $template = 'Cannot resolve %s from null.';

            throw new UnmappableSource(message: sprintf($template, new TypeName(type: $type)->toString()));
        }

        return $this->reader->builderOf(type: $type)->fromValue(value: null);
    }
}
