<?php

namespace LaraKube\Frameworks;

use RuntimeException;

/** A framework definition is missing a field or has one of the wrong kind. */
final class InvalidFramework extends RuntimeException
{
    public static function field(string $slug, string $field, string $expected): self
    {
        return new self("Framework [{$slug}]: [{$field}] must be {$expected}.");
    }
}
