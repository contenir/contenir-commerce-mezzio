<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Factory;

use Contenir\Commerce\Mezzio\Exception\InvalidServiceException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;

use function is_array;

/**
 * Fetches container services of a known type, and the application config.
 *
 * @internal
 */
final class Services
{
    /**
     * The application config, or an empty array when the container has none.
     *
     * @return array<mixed>
     *
     * @throws ContainerExceptionInterface
     *
     * @mago-expect analysis:mixed-assignment The config is untyped; its type is checked here.
     */
    public static function config(ContainerInterface $container): array
    {
        $config = $container->has('config') ? $container->get('config') : [];

        return is_array($config) ? $config : [];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $type
     *
     * @return T
     *
     * @throws ContainerExceptionInterface
     * @throws InvalidServiceException When the service has another type.
     *
     * @mago-expect analysis:mixed-assignment Container services are untyped; the type is checked here.
     */
    public static function get(ContainerInterface $container, string $type): object
    {
        $service = $container->get($type);
        if (! $service instanceof $type) {
            throw InvalidServiceException::forService($type, $type, $service);
        }

        return $service;
    }
}
