<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use TinyBlocks\Mapper\Internal\Metadata\ArrayReading;
use TinyBlocks\Mapper\Internal\Metadata\ClassDescriptor;
use TinyBlocks\Mapper\Internal\Metadata\DeclaredProperty;
use TinyBlocks\Mapper\Internal\Metadata\ValueForm;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;

use function is_null;

final readonly class PropertyMatch
{
    public function __construct(
        private DeclaredType $type,
        private ClassDescriptor $owner,
        private ArrayReading $reading
    ) {
    }

    public function holds(DeclaredProperty $property): bool
    {
        $class = $property->type->className();
        $isScalar = is_null($class) && $property->type->form() === ValueForm::SCALAR;

        return match (true) {
            $this->reading !== ArrayReading::WHOLE => $class === $this->type->className(),
            is_null($this->owner->singleProperty)  => false,
            default                                => !$isScalar || $this->type->form() === ValueForm::OPEN
        };
    }
}
