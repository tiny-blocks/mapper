<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Types;

use ReflectionClass;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Metadata\Descriptors;
use TinyBlocks\Mapper\Internal\Metadata\Kind;
use TinyBlocks\Mapper\Internal\Metadata\Properties;
use TinyBlocks\Mapper\Internal\Metadata\ScalarCodecs;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;

use function class_exists;
use function get_parent_class;
use function in_array;
use function interface_exists;
use function is_null;

final readonly class ClassType implements DeclaredType
{
    private const array CONVERTED_TYPES = [
        'NULL'              => true,
        'array'             => true,
        'double'            => true,
        'object'            => true,
        'string'            => true,
        'boolean'           => true,
        'integer'           => true,
        'resource'          => true,
        'resource (closed)' => true
    ];

    private function __construct(private string $class)
    {
    }

    public static function named(string $name, string $owner): ClassType
    {
        return new ClassType(class: match ($name) {
            'self'   => $owner,
            'parent' => get_parent_class($owner),
            default  => $name
        });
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

    public function isAcyclic(string ...$visited): bool
    {
        return (class_exists($this->class, false) || interface_exists($this->class, false))
            && Descriptors::of(type: $this->class)->isSealed()
            && Descriptors::of(type: $this->class)->isAcyclic(...$visited);
    }

    public function convertedTypes(): array
    {
        return self::CONVERTED_TYPES;
    }

    public function reducesToScalar(string ...$visited): bool
    {
        $reflection = class_exists($this->class) ? new ReflectionClass($this->class) : null;
        $kind = Kind::of(type: $this->class, scalarCodecs: ScalarCodecs::declaredBy(reflection: $reflection));

        if ($kind->collapses()) {
            return true;
        }

        $isExpandable = $kind === Kind::OBJECT && !in_array($this->class, $visited, true);
        $single = $isExpandable ? Properties::singleOf(reflection: $reflection) : null;

        return !is_null($single) && $single->type->reducesToScalar($this->class, ...$visited);
    }
}
