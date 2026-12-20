<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Spider\Event\EventDispatcher;
use Spider\Event\ListenerProvider;
use Tests\Fixtures\Event\BaseEvent;
use Tests\Fixtures\Event\StoppableFixtureEvent;

/**
 * The PSR-14 dispatcher rules: the emitter gets its own event object back,
 * a stoppable event is checked before every listener, and listener
 * exceptions are not caught or wrapped.
 */
final class EventDispatcherPsr14Test extends TestCase
{
    private ListenerProvider $listeners;
    private EventDispatcherInterface $dispatcher;

    protected function setUp(): void
    {
        $this->listeners = new ListenerProvider();
        $this->dispatcher = new EventDispatcher($this->listeners);
    }

    public function test_dispatch_returns_the_same_event_object(): void
    {
        $this->listeners->listen(BaseEvent::class, static function (BaseEvent $event): void {
            $event->calls[] = 'changed';
        });
        $event = new BaseEvent();
        $stoppable = new StoppableFixtureEvent();

        self::assertSame($event, $this->dispatcher->dispatch($event));
        self::assertSame(['changed'], $event->calls);
        self::assertSame($stoppable, $this->dispatcher->dispatch($stoppable));
    }

    public function test_an_event_that_is_already_stopped_reaches_no_listener(): void
    {
        $this->listenStoppable('first');
        $this->listenStoppable('second');
        $event = new StoppableFixtureEvent();
        $event->stop();

        $this->dispatcher->dispatch($event);

        self::assertSame([], $event->calls);
        self::assertSame(1, $event->stopChecks);
    }

    public function test_stopping_the_event_skips_the_remaining_listeners(): void
    {
        $this->listenStoppable('first');
        $this->listeners->listen(StoppableFixtureEvent::class, static function (StoppableFixtureEvent $event): void {
            $event->calls[] = 'stopper';
            $event->stop();
        });
        $this->listenStoppable('third');
        $event = new StoppableFixtureEvent();

        $this->dispatcher->dispatch($event);

        self::assertSame(['first', 'stopper'], $event->calls);
    }

    public function test_a_stoppable_event_is_checked_before_every_listener(): void
    {
        $this->listenStoppable('first');
        $this->listenStoppable('second');
        $this->listenStoppable('third');
        $event = new StoppableFixtureEvent();

        $this->dispatcher->dispatch($event);

        self::assertSame(['first', 'second', 'third'], $event->calls);
        self::assertSame(3, $event->stopChecks);
    }

    public function test_a_listener_exception_propagates_unchanged(): void
    {
        $thrown = new \DomainException('listener failed');
        $this->listeners->listen(BaseEvent::class, static function () use ($thrown): void {
            throw $thrown;
        });
        $this->listeners->listen(BaseEvent::class, static function (BaseEvent $event): void {
            $event->calls[] = 'after';
        });
        $event = new BaseEvent();

        try {
            $this->dispatcher->dispatch($event);
            self::fail('The listener exception was swallowed.');
        } catch (\DomainException $caught) {
            self::assertSame($thrown, $caught);
        }
        self::assertSame([], $event->calls);
    }

    public function test_an_event_that_is_not_stoppable_reaches_every_listener(): void
    {
        foreach (['first', 'second', 'third'] as $name) {
            $this->listeners->listen(BaseEvent::class, static function (BaseEvent $event) use ($name): void {
                $event->calls[] = $name;
            });
        }
        $event = new BaseEvent();

        $this->dispatcher->dispatch($event);

        self::assertSame(['first', 'second', 'third'], $event->calls);
    }

    public function test_an_event_without_listeners_comes_back_untouched(): void
    {
        $event = new StoppableFixtureEvent();

        self::assertSame($event, $this->dispatcher->dispatch($event));
        self::assertSame(0, $event->stopChecks);
    }

    private function listenStoppable(string $name): void
    {
        $this->listeners->listen(StoppableFixtureEvent::class, static function (StoppableFixtureEvent $event) use ($name): void {
            $event->calls[] = $name;
        });
    }
}
