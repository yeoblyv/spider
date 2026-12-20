<?php

declare(strict_types=1);

namespace Spider\Event;

use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * A PSR-14 event dispatcher that calls the provider's listeners one after
 * another, in the order the provider returns them.
 *
 * For a stoppable event it checks isPropagationStopped() before every
 * listener, the first included, and returns as soon as it is true. An
 * exception thrown by a listener reaches the caller unchanged, and the
 * remaining listeners do not run.
 *
 * @since 1.0.0
 */
final class EventDispatcher implements EventDispatcherInterface
{
    public function __construct(private readonly ListenerProviderInterface $listeners)
    {
    }

    /**
     * Pass $event to its listeners and return the same object, which they
     * may have changed.
     */
    public function dispatch(object $event): object
    {
        foreach ($this->listeners->getListenersForEvent($event) as $listener) {
            if ($event instanceof StoppableEventInterface && $event->isPropagationStopped()) {
                return $event;
            }
            $listener($event);
        }

        return $event;
    }
}
