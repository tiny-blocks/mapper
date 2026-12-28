<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper\Internal\Deserialization;

use Exception;
use ReflectionMethod;
use TinyBlocks\Mapper\Exceptions\UnmappableSource;
use TinyBlocks\Mapper\Internal\InvalidValues;
use TinyBlocks\Mapper\Internal\Refusal;
use TinyBlocks\Mapper\Internal\TypeName;
use TypeError;
use ValueError;

use function get_debug_type;
use function is_object;
use function sprintf;

final readonly class FactoryCall
{
    public function __construct(
        public string $type,
        public ReflectionMethod $factory,
        private InvalidValues $invalidValues
    ) {
    }

    public function with(array $arguments): object
    {
        try {
            $instance = $this->factory->invokeArgs(null, $arguments);
        } catch (TypeError | ValueError $failure) {
            throw Refusal::ofType(type: $this->type)->causedBy(failure: $failure);
        } catch (Exception $failure) {
            throw $this->invalidValues->failureOf(refusal: Refusal::ofType(type: $this->type), failure: $failure);
        }

        if (!is_object($instance)) {
            $template = 'Factory %s::%s returned %s, and not an object.';

            throw new UnmappableSource(message: sprintf(
                $template,
                new TypeName(type: $this->factory->class)->toString(),
                $this->factory->name,
                get_debug_type($instance)
            ));
        }

        return $instance;
    }
}
