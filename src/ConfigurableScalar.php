<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

/**
 * Type with a {@see ScalarCodec} whose scalar depends on the {@see Configuration} of the write.
 *
 * <p>The mapper calls it in place of the encode method when the configuration preserves microseconds, the only option
 * that changes a scalar. Any other write uses the encode method, so both must agree when the configuration does not
 * preserve them. A type without a {@see ScalarCodec} of its own is written as it would be without this contract, and a
 * registered {@see Codec} takes precedence over it.</p>
 */
interface ConfigurableScalar
{
    /**
     * Returns the scalar that represents the instance under the given configuration.
     *
     * @param Configuration $configuration The options of the write, such as
     *                                     {@see Configuration::preservesMicroseconds()}.
     * @return string|int|float|bool The scalar, in a form that a decode method of the type reads.
     */
    public function toScalar(Configuration $configuration): string|int|float|bool;
}
