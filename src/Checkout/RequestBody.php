<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Checkout;

use SensitiveParameter;

use function is_array;
use function is_string;

/**
 * Reads a field of a request's parsed body.
 *
 * @internal
 */
final class RequestBody
{
    /**
     * The field's value; empty when the body has no such field, or it is not a string.
     *
     * @mago-expect analysis:mixed-assignment The body is untyped; the field is checked here.
     */
    public static function string(#[SensitiveParameter] mixed $body, string $name): string
    {
        $value = is_array($body) ? $body[$name] ?? '' : '';

        return is_string($value) ? $value : '';
    }
}
