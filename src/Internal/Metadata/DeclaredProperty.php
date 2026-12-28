<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Metadata;

use Error;
use PropertyHookType;
use ReflectionParameter;
use ReflectionProperty;
use Throwable;
use TinyBlocks\Mapper\Exceptions\UnexpectedKey;
use TinyBlocks\Mapper\Exceptions\UnknownSubtype;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\Deserialization\ValueReader;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\Types\DeclaredType;
use TinyBlocks\Mapper\Internal\Types\DeclaredTypes;
use TinyBlocks\Mapper\Internal\Types\NullableType;

use function is_null;

final readonly class DeclaredProperty
{
    private const string NO_SLOT = "\0";

    /** @param array<string, true> $converted */
    private function __construct(
        public string $name,
        public string $slot,
        public DeclaredType $type,
        public ReflectionProperty $property,
        public array $converted,
        private ?ReflectionParameter $defaulted
    ) {
    }

    public static function from(ReflectionProperty $property, ?ReflectionParameter $parameter): DeclaredProperty
    {
        $type = DeclaredTypes::of(type: $property->getType(), owner: $property->class);
        $isDefaulted = $property->isPromoted() && $parameter?->isDefaultValueAvailable();

        return new DeclaredProperty(
            name: $property->name,
            slot: $property->hasHook(PropertyHookType::Get) ? self::NO_SLOT : $property->getMangledName(),
            type: $type,
            property: $property,
            converted: $type->convertedTypes(),
            defaulted: $isDefaulted ? $parameter : null
        );
    }

    public function form(): ValueForm
    {
        return $this->isComputed() ? ValueForm::COMPUTED : $this->type->form();
    }

    public function resolve(mixed $value, ValueReader $reader): mixed
    {
        try {
            return $this->type->resolve(value: $value, reader: $reader);
        } catch (UnexpectedKey | UnknownSubtype | UnmappableSource $failure) {
            throw $this->failureOf(failure: $failure, invalidValues: $reader->invalidValues);
        }
    }

    public function valueOr(mixed $absent, object $instance): mixed
    {
        try {
            return $this->property->getValue($instance);
        } catch (Error $failure) {
            $loaded = match (true) {
                $this->property->isLazy($instance),
                $this->property->isInitialized($instance) => throw $failure,
                default                                   => $this->property
                    ->getDeclaringClass()
                    ->initializeLazyObject($instance)
            };

            return $this->property->isInitialized($loaded) ? $this->property->getValue($loaded) : $absent;
        }
    }

    public function complete(object $instance): void
    {
        if (!is_null($this->defaulted)) {
            $this->property->setValue($instance, $this->defaulted->getDefaultValue());
        }
    }

    public function failureOf(Throwable $failure, InvalidValues $invalidValues): Throwable
    {
        $refusal = Refusal::ofProperty(name: $this->name, type: $this->property->class);
        $isRefused = $failure instanceof UnexpectedKey
            || $failure instanceof UnknownSubtype
            || $failure instanceof UnmappableSource
            || $failure instanceof Error;

        return $isRefused
            ? $refusal->causedBy(failure: $failure)
            : $invalidValues->failureOf(refusal: $refusal, failure: $failure);
    }

    public function isComputed(): bool
    {
        return $this->property->isVirtual()
            && $this->property->hasHook(PropertyHookType::Get)
            && !$this->property->hasHook(PropertyHookType::Set);
    }

    public function isNullable(): bool
    {
        return $this->type instanceof NullableType;
    }

    public function isOptional(): bool
    {
        return !is_null($this->defaulted) || $this->property->hasDefaultValue() || $this->isWriteOnly();
    }

    public function acceptsNull(): bool
    {
        return ($this->property->getSettableType()?->allowsNull() ?? true);
    }

    public function isWriteOnly(): bool
    {
        return $this->property->isVirtual()
            && $this->property->hasHook(PropertyHookType::Set)
            && !$this->property->hasHook(PropertyHookType::Get);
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
        if (is_null($instance)) {
            return null;
        }

        if ($this->property->isInitialized($instance)) {
            return $this->property->getValue($instance);
        }

        $class = $this->property->getDeclaringClass();
        $isLazy = $class->isUninitializedLazyObject($instance)
            || $class->initializeLazyObject($instance) !== $instance;

        return $isLazy ? $this->valueOr(absent: null, instance: $instance) : null;
    }
}
