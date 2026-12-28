<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use ReflectionType;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Internal\ReceivedValue;

use function is_float;
use function is_string;
use function sprintf;

final readonly class OpenType implements DeclaredType
{
    private const array CONVERTED_TYPES = ['double' => true, 'string' => true];

    private function __construct(private ValueForm $form, private string $name, private UnionMembers $members)
    {
    }

    public static function from(?ReflectionType $type): OpenType
    {
        $name = (string) $type;

        return new OpenType(form: ValueForm::of(type: $type), name: $name, members: UnionMembers::of(union: $name));
    }

    public function form(): ValueForm
    {
        return $this->form;
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        $text = '%s';
        $template = 'Value "%s" fits no type of %s.';

        return match (true) {
            $this->members->keep(value: $value)                           => $value,
            is_float($value) && $this->members->include(scalar: 'string') => sprintf(
                $text,
                new TextType()->resolve(value: $value, reader: $reader)
            ),
            is_string($value) && $this->members->include(scalar: 'bool')  => new BooleanType()->resolve(
                value: $value,
                reader: $reader
            ),
            default                                                       => throw new UnmappableSource(
                message: sprintf($template, new ReceivedValue(value: $value)->toString(), $this->name)
            )
        };
    }

    public function className(): ?string
    {
        return null;
    }

    public function isAcyclic(string ...$visited): bool
    {
        return false;
    }

    public function convertedTypes(): array
    {
        return $this->members->areFree() ? [] : self::CONVERTED_TYPES;
    }

    public function reducesToScalar(string ...$visited): bool
    {
        return false;
    }
}
