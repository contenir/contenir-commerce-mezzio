<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Exception;

use InvalidArgumentException as SplInvalidArgumentException;

/**
 * A value passed to the package is not valid: a variant id or quantity below its minimum, or an option of the wrong
 * type.
 *
 * @api
 */
final class InvalidArgumentException extends SplInvalidArgumentException implements ExceptionInterface {}
