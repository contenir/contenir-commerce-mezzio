<?php

declare(strict_types=1);

namespace Contenir\Commerce\Mezzio\Tests\TestAsset\Event;

use Override;
use Psr\EventDispatcher\EventDispatcherInterface;

use function array_values;

/**
 * A PSR-14 dispatcher that calls every listener it is given with every event.
 */
final readonly class ListenerDispatcher implements EventDispatcherInterface
{
    /**
     * @var list<callable(object): void>
     */
    private array $listeners;

    /**
     * @param callable(object): void ...$listeners
     */
    public function __construct(callable ...$listeners)
    {
        $this->listeners = array_values($listeners);
    }

    #[Override]
    public function dispatch(object $event): object
    {
        foreach ($this->listeners as $listener) {
            $listener($event);
        }

        return $event;
    }
}
