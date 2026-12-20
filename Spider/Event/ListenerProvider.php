<?php

declare(strict_types=1);

namespace Spider\Event;

use Psr\EventDispatcher\ListenerProviderInterface;

/**
 * A PSR-14 listener provider that holds listeners registered with listen().
 *
 * A listener receives every event that is an instance of the class or
 * interface it was registered for, so a listener for a parent class or an
 * interface also receives subclass events. Listeners run by priority, the
 * highest first; listeners with the same priority run in registration order.
 *
 * To build a listener's service only when an event arrives, register a
 * closure that resolves it from the container.
 *
 * @since 1.0.0
 */
final class ListenerProvider implements ListenerProviderInterface
{
    /** @var list<array{class: string, listener: callable, priority: int}> */
    private array $listeners = [];

    /**
     * Register $listener for events that are instances of $eventClass.
     *
     * @param class-string $eventClass A class or interface name.
     * @param callable $listener Called with the event; its return value is ignored.
     * @param int $priority Higher runs earlier; equal priorities keep registration order.
     *
     * @throws \InvalidArgumentException When $eventClass names no class or interface.
     */
    public function listen(string $eventClass, callable $listener, int $priority = 0): void
    {
        if (!class_exists($eventClass) && !interface_exists($eventClass)) {
            throw new \InvalidArgumentException("Cannot listen to {$eventClass}: no such class or interface.");
        }

        $this->listeners[] = ['class' => $eventClass, 'listener' => $listener, 'priority' => $priority];
    }

    /**
     * The listeners for $event, highest priority first, then in
     * registration order.
     *
     * @return list<callable>
     */
    public function getListenersForEvent(object $event): iterable
    {
        $matching = [];
        foreach ($this->listeners as $order => $entry) {
            if ($event instanceof $entry['class']) {
                $matching[] = [$entry['priority'], $order, $entry['listener']];
            }
        }
        usort($matching, static fn (array $a, array $b): int => [$b[0], $a[1]] <=> [$a[0], $b[1]]);

        return array_map(static fn (array $entry): callable => $entry[2], $matching);
    }
}
