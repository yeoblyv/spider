<?php

declare(strict_types=1);

namespace Tests\Integration\Skeleton;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Spider\Container\Container;
use Spider\Event\EventDispatcher;
use Spider\Event\ListenerProvider;
use Spider\Plugin\PluginManager;
use Tests\Fixtures\Event\BaseEvent;
use Tests\Functional\Support\SkeletonApp;

/**
 * The skeleton's bootstrap discovers plugins from the vendor directory of
 * the autoloader in use (here the library's, which holds no plugin) and
 * binds the PSR-14 services. Each test runs in its own process, because
 * the bootstrap reads and loads process environment variables.
 */
final class PluginWiringTest extends TestCase
{
    private bool $cacheDirectoryExisted = true;

    protected function setUp(): void
    {
        $this->cacheDirectoryExisted = is_dir(self::cacheDirectory());
    }

    protected function tearDown(): void
    {
        $directory = self::cacheDirectory();
        if (!$this->cacheDirectoryExisted && is_dir($directory) && count(scandir($directory) ?: []) === 2) {
            rmdir($directory);
        }
    }

    #[RunInSeparateProcess]
    public function test_the_skeleton_boots_with_an_empty_plugin_list_when_no_plugin_is_installed(): void
    {
        $container = self::boot();

        $plugins = $container->get(PluginManager::class);
        self::assertInstanceOf(PluginManager::class, $plugins);
        self::assertSame([], $plugins->plugins());
    }

    #[RunInSeparateProcess]
    public function test_the_event_dispatcher_calls_listeners_added_to_the_shared_provider(): void
    {
        $container = self::boot();
        $provider = $container->get(ListenerProvider::class);
        self::assertInstanceOf(ListenerProvider::class, $provider);
        self::assertSame($provider, $container->get(ListenerProviderInterface::class));

        $provider->listen(BaseEvent::class, static function (BaseEvent $event): void {
            $event->calls[] = 'heard';
        });
        $dispatcher = $container->get(EventDispatcherInterface::class);
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        $event = $dispatcher->dispatch(new BaseEvent());

        self::assertSame(['heard'], $event->calls);
    }

    private static function boot(): Container
    {
        $environment = [
            'APP_ENV' => 'prod',
            'APP_DEBUG' => 'false',
            'LOG_LEVEL' => 'warning',
            'APP_KEY' => base64_encode(str_repeat('k', 32)),
            'APP_PREVIOUS_KEYS' => '',
        ];
        foreach ($environment as $name => $value) {
            putenv("{$name}={$value}");
        }

        /** @var Container $container */
        $container = require SkeletonApp::root() . '/bootstrap.php';

        return $container;
    }

    private static function cacheDirectory(): string
    {
        return SkeletonApp::root() . DIRECTORY_SEPARATOR . 'Private' . DIRECTORY_SEPARATOR . 'Cache';
    }
}
