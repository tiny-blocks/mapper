<?php

declare(strict_types=1);

namespace TinyBlocks\Mapper;

/**
 * Default implementation of <code>JsonSerializable</code> for a type that writes itself through <code>toJson()</code>.
 *
 * <p>The class declares <code>JsonSerializable</code> and its own <code>toJson()</code>. <code>json_encode</code> then
 * writes the same form, also when the instance is nested in another value.</p>
 */
trait JsonBehavior
{
    /**
     * Returns the instance as JSON.
     *
     * @return string The JSON text of the instance.
     */
    abstract public function toJson(): string;

    /**
     * Returns the value that <code>json_encode</code> writes, read from {@see JsonBehavior::toJson()}.
     *
     * @return mixed The decoded value, whose objects are associative arrays.
     */
    public function jsonSerialize(): mixed
    {
        return json_decode($this->toJson(), true);
    }
}
