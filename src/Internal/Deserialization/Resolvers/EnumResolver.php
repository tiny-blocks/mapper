<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization\Resolvers;

use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function is_int;
use function is_null;
use function is_string;
use function sprintf;

final readonly class EnumResolver implements TypeResolver
{
    public function __construct(private string $type, private array $cases)
    {
    }

    public function resolve(mixed $value): object
    {
        $case = is_int($value) || is_string($value) ? ($this->cases[$value] ?? null) : null;

        if (is_null($case)) {
            $template = 'No case matches "%s" on enum %s.';

            throw new UnmappableSource(
                message: sprintf($template, new ReceivedValue(value: $value)->toString(), $this->type)
            );
        }

        return $case;
    }
}
