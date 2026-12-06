<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Exception;

use Psr\Container\ContainerExceptionInterface;
use RuntimeException;

use function get_debug_type;
use function sprintf;

/**
 * A container service is not what it must be.
 *
 * @api
 */
final class InvalidServiceException extends RuntimeException implements ContainerExceptionInterface, ExceptionInterface
{
    public static function forService(string $name, string $type, mixed $service): self
    {
        return new self(sprintf('Service "%s" must be a %s, %s given', $name, $type, get_debug_type($service)));
    }
}
