<?php

declare(strict_types=1);

namespace Tests\Unit\Plugin;

use PHPUnit\Framework\TestCase;
use Spider\Plugin\ComposerPluginDiscovery;
use Spider\Plugin\PluginInterface;

/**
 * skeleton/spider-plugin is the starting point plugin authors copy, so it
 * must be a package that discovery loads as it is.
 */
final class PluginSkeletonTest extends TestCase
{
    private static function root(): string
    {
        return dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'skeleton' . DIRECTORY_SEPARATOR . 'spider-plugin';
    }

    public function test_its_manifest_declares_a_spider_plugin_for_spider_1(): void
    {
        $manifest = json_decode((string) file_get_contents(self::root() . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($manifest);

        self::assertSame('spider-plugin', $manifest['type'] ?? null);
        self::assertSame('^1.0', $manifest['require']['yeoblyv/spider'] ?? null);
        self::assertSame('Vendor\\PluginName\\ExamplePlugin', $manifest['extra']['spider']['plugin'] ?? null);
    }

    public function test_discovery_loads_its_example_plugin(): void
    {
        // The skeleton's namespace is not autoloaded in this repository.
        require_once self::root() . '/src/ExamplePlugin.php';

        $plugins = (new ComposerPluginDiscovery([
            'versions' => ['vendor/plugin-name' => ['type' => 'spider-plugin', 'install_path' => self::root()]],
        ]))->discover();

        self::assertCount(1, $plugins);
        self::assertInstanceOf(PluginInterface::class, $plugins[0]);
        self::assertSame('Vendor\\PluginName\\ExamplePlugin', $plugins[0]::class);
    }
}
