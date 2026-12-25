<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\ReceivedValue;

final readonly class EnumResolver
{
    public function resolve(mixed $value, ClassDescriptor $descriptor): object
    {
        $case = is_int($value) || is_string($value) ? ($descriptor->cases[$value] ?? null) : null;

        if (is_null($case)) {
            $template = 'No case matches "%s" on enum %s.';

            throw new UnmappableSource(
                message: sprintf($template, new ReceivedValue(value: $value)->toString(), $descriptor->type)
            );
        }

        return $case;
    }
}
