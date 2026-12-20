<?php

declare(strict_types=1);

namespace Tests\Unit\Plugin;

use PHPUnit\Framework\TestCase;
use Spider\Container\Container;
use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginManager;
use Tests\Fixtures\Plugin\RecordingPlugin;

final class PluginManagerTest extends TestCase
{
    public function test_every_plugin_registers_before_any_plugin_boots(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $manager = new PluginManager([
            new RecordingPlugin('a', $log),
            new RecordingPlugin('b', $log),
            new RecordingPlugin('c', $log),
        ]);
        $container = new Container();

        $manager->register($container);
        $manager->boot($container);

        self::assertSame(['register a', 'register b', 'register c', 'boot a', 'boot b', 'boot c'], $log->getArrayCopy());
    }

    public function test_a_plugin_boots_with_a_service_that_a_later_plugin_registered(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $seen = null;
        // "b" comes first, as discovery orders a package that sorts before "a"'s.
        $first = new RecordingPlugin('b', $log, onBoot: static function (ContainerInterface $c) use (&$seen): void {
            $seen = $c->get('a.greeting');
        });
        $second = new RecordingPlugin('a', $log, onRegister: static function (ContainerInterface $c): void {
            $c->set('a.greeting', static fn (): string => 'hello from a');
        });
        $manager = new PluginManager([$first, $second]);
        $container = new Container();

        $manager->register($container);
        $manager->boot($container);

        self::assertSame('hello from a', $seen);
    }

    public function test_boot_before_register_throws(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $manager = new PluginManager([new RecordingPlugin('a', $log)]);

        try {
            $manager->boot(new Container());
            self::fail('Plugins booted without being registered.');
        } catch (\LogicException $e) {
            self::assertSame('Plugins must be registered before they boot.', $e->getMessage());
        }
        self::assertSame([], $log->getArrayCopy());
    }

    public function test_a_second_boot_throws(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $manager = new PluginManager([new RecordingPlugin('a', $log)]);
        $container = new Container();
        $manager->register($container);
        $manager->boot($container);

        try {
            $manager->boot($container);
            self::fail('Plugins booted twice.');
        } catch (\LogicException $e) {
            self::assertSame('Plugins are already booted.', $e->getMessage());
        }
        self::assertSame(['register a', 'boot a'], $log->getArrayCopy());
    }

    public function test_a_second_register_throws(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $manager = new PluginManager([new RecordingPlugin('a', $log)]);
        $container = new Container();
        $manager->register($container);

        try {
            $manager->register($container);
            self::fail('Plugins registered twice.');
        } catch (\LogicException $e) {
            self::assertSame('Plugins are already registered.', $e->getMessage());
        }
        self::assertSame(['register a'], $log->getArrayCopy());
    }

    public function test_an_empty_plugin_list_touches_nothing(): void
    {
        $container = $this->createMock(ContainerInterface::class);
        $container->expects(self::never())->method(self::anything());
        $manager = new PluginManager([]);

        $manager->register($container);
        $manager->boot($container);

        self::assertSame([], $manager->plugins());
    }

    public function test_plugins_are_kept_in_the_given_order(): void
    {
        /** @var \ArrayObject<int, string> $log */
        $log = new \ArrayObject();
        $plugins = [new RecordingPlugin('b', $log), new RecordingPlugin('a', $log)];

        self::assertSame($plugins, (new PluginManager($plugins))->plugins());
    }

    public function test_an_entry_that_is_not_a_plugin_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Every plugin must implement Spider\\Plugin\\PluginInterface.');

        /** @phpstan-ignore argument.type */
        new PluginManager([new \stdClass()]);
    }
}
