<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use PropertyHookType;
use ReflectionMethod;
use ReflectionParameter;
use ReflectionProperty;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;
use TinyBlocks\Mapper\Internal\Types\DeclaredTypes;
use TinyBlocks\Mapper\Internal\Types\NullableType;
use TypeError;
use ValueError;

final readonly class DeclaredProperty
{
    private function __construct(
        public string $name,
        public DeclaredType $type,
        private Refusal $refusal,
        private ReflectionProperty $property,
        private ?ReflectionParameter $defaulted
    ) {
    }

    public static function from(ReflectionProperty $property, ?ReflectionMethod $constructor): DeclaredProperty
    {
        $name = $property->getName();
        $promoted = $property->isPromoted()
            ? array_find(
                $constructor->getParameters(),
                static fn(ReflectionParameter $parameter): bool => $parameter->getName() === $name
            )
            : null;

        return new DeclaredProperty(
            name: $name,
            type: DeclaredTypes::of(type: $property->getType()),
            refusal: Refusal::ofProperty(name: $name, type: $property->class),
            property: $property,
            defaulted: $promoted?->isDefaultValueAvailable() ? $promoted : null
        );
    }

    public function form(): ValueForm
    {
        return $this->isComputed() ? ValueForm::COMPUTED : $this->type->form();
    }

    public function assign(mixed $value, ValueReader $reader, object $instance): void
    {
        try {
            $this->property->setValue($instance, $this->type->resolve(value: $value, reader: $reader));
        } catch (UnmappableSource | TypeError | ValueError $failure) {
            throw $this->refusal->causedBy(failure: $failure);
        }
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        try {
            return $this->type->resolve(value: $value, reader: $reader);
        } catch (UnmappableSource $failure) {
            throw $this->refusal->causedBy(failure: $failure);
        }
    }

    public function valueOf(object $instance): mixed
    {
        return $this->property->getValue($instance);
    }

    public function complete(object $instance): void
    {
        if (!is_null($this->defaulted)) {
            $this->property->setValue($instance, $this->defaulted->getDefaultValue());
        }
    }

    public function isComputed(): bool
    {
        return $this->property->isVirtual() && !$this->property->hasHook(PropertyHookType::Set);
    }

    public function isNullable(): bool
    {
        return $this->type instanceof NullableType;
    }

    public function isOptional(): bool
    {
        return !is_null($this->defaulted) || $this->property->hasDefaultValue();
    }

    public function defaultValue(): mixed
    {
        return is_null($this->defaulted) ? $this->property->getDefaultValue() : $this->defaulted->getDefaultValue();
    }

    public function collapsesInto(string $owner): bool
    {
        return is_null($this->type->className()) || $this->type->reducesToScalar($owner);
    }

    public function declaringType(): string
    {
        return $this->property->class;
    }

    public function initializedValueOf(?object $instance): mixed
    {
        return !is_null($instance) && $this->property->isInitialized($instance)
            ? $this->property->getValue($instance)
            : null;
    }
}
