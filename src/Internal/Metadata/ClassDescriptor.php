<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use Error;
use ReflectionClass;
use ReflectionException;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\IterableMappable;

final readonly class ClassDescriptor
{
    public function __construct(
        public ValueForm $form,
        public Kind $kind,
        public string $type,
        public array $cases,
        public ?string $factory,
        public ?ReflectionClass $reflection,
        public ?string $elementType,
        public array $scalarCodecs,
        public ?DeclaredProperty $singleProperty,
        public array $declaredProperties,
        public array $hydratedProperties
    ) {
    }

    public function open(array $source): mixed
    {
        return $this->form->open(type: $this->type, source: $source);
    }

    public function isOptional(): bool
    {
        return array_all(
            $this->hydratedProperties,
            static fn(DeclaredProperty $property): bool => $property->isOptional()
        );
    }

    public function newInstance(): object
    {
        if (is_null($this->reflection)) {
            $template = 'Cannot build an instance of %s: it is not a class.';

            throw new UnmappableSource(message: sprintf($template, $this->type));
        }

        try {
            return $this->reflection->newInstanceWithoutConstructor();
        } catch (Error | ReflectionException $failure) {
            $template = 'Cannot build an instance of %s: %s.';

            throw new UnmappableSource(
                message: sprintf($template, $this->type, $failure->getMessage()),
                previous: $failure
            );
        }
    }

    public function isCollection(): bool
    {
        return is_a($this->type, IterableMappable::class, true);
    }

    public function isDecomposable(): bool
    {
        return $this->kind === Kind::OBJECT && $this->declaredProperties !== [];
    }
}
