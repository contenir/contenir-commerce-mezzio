<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Container;

use Override;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use RuntimeException;

use function array_key_exists;

/**
 * A container holding the services it is given.
 */
final readonly class ArrayContainer implements ContainerInterface
{
    /**
     * @param array<string, mixed> $services
     */
    public function __construct(
        private array $services,
    ) {}

    #[Override]
    public function get(string $id): mixed
    {
        if (! $this->has($id)) {
            throw new class("No service {$id}") extends RuntimeException implements NotFoundExceptionInterface {};
        }

        return $this->services[$id];
    }

    #[Override]
    public function has(string $id): bool
    {
        return array_key_exists($id, $this->services);
    }
}
