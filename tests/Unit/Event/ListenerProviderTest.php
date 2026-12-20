<?php

declare(strict_types=1);

namespace Tests\Unit\Event;

use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\ListenerProviderInterface;
use Spider\Event\ListenerProvider;
use Tests\Fixtures\Event\BaseEvent;
use Tests\Fixtures\Event\ChildEvent;
use Tests\Fixtures\Event\TaggedEvent;
use Tests\Fixtures\Event\UnrelatedEvent;

final class ListenerProviderTest extends TestCase
{
    public function test_it_is_a_psr14_listener_provider(): void
    {
        self::assertInstanceOf(ListenerProviderInterface::class, new ListenerProvider());
    }

    public function test_listeners_run_by_priority_and_ties_keep_registration_order(): void
    {
        $provider = new ListenerProvider();
        $provider->listen(BaseEvent::class, self::recorder('first default'));
        $provider->listen(BaseEvent::class, self::recorder('first high'), 10);
        $provider->listen(BaseEvent::class, self::recorder('low'), -5);
        $provider->listen(BaseEvent::class, self::recorder('second default'));
        $provider->listen(BaseEvent::class, self::recorder('second high'), 10);

        self::assertSame(
            ['first high', 'second high', 'first default', 'second default', 'low'],
            self::listenerCalls($provider, new BaseEvent()),
        );
    }

    public function test_listeners_for_a_parent_class_or_an_interface_receive_the_event(): void
    {
        $provider = new ListenerProvider();
        $provider->listen(ChildEvent::class, self::recorder('child'));
        $provider->listen(TaggedEvent::class, self::recorder('tagged'));
        $provider->listen(BaseEvent::class, self::recorder('base'));
        $provider->listen(UnrelatedEvent::class, self::recorder('unrelated'));

        self::assertSame(['child', 'tagged', 'base'], self::listenerCalls($provider, new ChildEvent()));
        self::assertSame(['base'], self::listenerCalls($provider, new BaseEvent()));
    }

    public function test_an_event_without_listeners_gets_none(): void
    {
        $provider = new ListenerProvider();
        $provider->listen(BaseEvent::class, self::recorder('base'));

        self::assertSame([], [...$provider->getListenersForEvent(new UnrelatedEvent())]);
    }

    public function test_listening_to_an_unknown_class_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot listen to Tests\\Fixtures\\Event\\NoSuchEvent: no such class or interface.');

        /** @phpstan-ignore argument.type */
        (new ListenerProvider())->listen('Tests\\Fixtures\\Event\\NoSuchEvent', static function (): void {
        });
    }

    private static function recorder(string $name): \Closure
    {
        return static function (BaseEvent $event) use ($name): void {
            $event->calls[] = $name;
        };
    }

    /** @return list<string> */
    private static function listenerCalls(ListenerProvider $provider, BaseEvent $event): array
    {
        foreach ($provider->getListenersForEvent($event) as $listener) {
            $listener($event);
        }

        return $event->calls;
    }
}
