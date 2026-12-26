<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Metadata\Properties;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

final readonly class ClassType implements DeclaredType
{
    public function __construct(private string $class)
    {
    }

    public function form(): ValueForm
    {
        return Descriptors::of(type: $this->class)->form;
    }

    public function resolve(mixed $value, ValueReader $reader): object
    {
        return $reader->resolve(type: $this->class, value: $value);
    }

    public function className(): string
    {
        return $this->class;
    }

    public function reducesToScalar(string ...$visited): bool
    {
        $kind = Kind::of(type: $this->class);

        if ($kind !== Kind::OBJECT) {
            return $kind->hasScalarForm();
        }

        $single = in_array($this->class, $visited, true) ? null : Properties::singleOf(type: $this->class);

        return !is_null($single) && $single->type->reducesToScalar($this->class, ...$visited);
    }
}
