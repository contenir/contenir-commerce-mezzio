<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Console;

use Contenir\Commerce\Mezzio\Exception\InvalidArgumentException;
use Psr\Container\ContainerInterface;

use function get_debug_type;
use function is_file;
use function sprintf;
use function str_starts_with;

/**
 * The site's container, from the PHP file that returns it, as a Mezzio skeleton's config/container.php does.
 *
 * @api
 */
final class ContainerFile
{
    public const string DEFAULT = 'config/container.php';

    /**
     * @param string $path The file, absolute or from $cwd.
     *
     * @throws InvalidArgumentException When there is no such file, or it returns no container.
     *
     * @mago-expect analysis:mixed-assignment A PHP file returns whatever it returns; the container is checked here.
     */
    public static function load(string $path, string $cwd): ContainerInterface
    {
        $file = str_starts_with($path, '/') ? $path : "{$cwd}/{$path}";
        if (! is_file($file)) {
            throw new InvalidArgumentException(sprintf('There is no container file at %s', $file));
        }

        $container = (static fn(): mixed => require $file)();
        if (! $container instanceof ContainerInterface) {
            throw new InvalidArgumentException(sprintf(
                '%s must return a PSR-11 container, got %s',
                $file,
                get_debug_type($container),
            ));
        }

        return $container;
    }
}
