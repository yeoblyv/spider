<?php

declare(strict_types=1);

namespace Tests\Unit\Plugin;

use PHPUnit\Framework\TestCase;
use Spider\Plugin\ComposerPluginDiscovery;
use Spider\Plugin\PluginException;
use Tests\Fixtures\Plugin\AbstractFixturePlugin;
use Tests\Fixtures\Plugin\AlphaPlugin;
use Tests\Fixtures\Plugin\BetaPlugin;
use Tests\Fixtures\Plugin\ConstructorArgumentPlugin;
use Tests\Fixtures\Plugin\FixturePackage\FixturePlugin;
use Tests\Fixtures\Plugin\GammaPlugin;
use Tests\Fixtures\Plugin\NotAPlugin;
use Tests\Fixtures\Plugin\OptionalArgumentPlugin;

/**
 * Discovery over installed.php arrays shaped like the ones Composer writes,
 * with package composer.json files in a temporary vendor directory.
 */
final class ComposerPluginDiscoveryTest extends TestCase
{
    private string $vendor;

    protected function setUp(): void
    {
        $this->vendor = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-plugin-discovery-' . bin2hex(random_bytes(8));
        mkdir($this->vendor . DIRECTORY_SEPARATOR . 'composer', 0777, true);
    }

    protected function tearDown(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->vendor, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo) {
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }
        }
        rmdir($this->vendor);
    }

    public function test_an_empty_vendor_tree_has_no_plugins(): void
    {
        self::assertSame([], (new ComposerPluginDiscovery(self::installed([])))->discover());
    }

    public function test_packages_that_are_not_installed_spider_plugins_are_ignored(): void
    {
        $discovery = new ComposerPluginDiscovery(self::installed([
            'example/library' => $this->package('example/library', ['extra' => ['spider' => ['plugin' => BetaPlugin::class]]], 'library'),
            'example/plugin' => $this->plugin('example/plugin', AlphaPlugin::class),
            // Composer lists provided and replaced packages without a type or install path.
            'example/provided' => ['dev_requirement' => false, 'provided' => ['1.0']],
            'example/replaced' => ['dev_requirement' => false, 'replaced' => ['1.0']],
            'example/metapackage' => ['type' => 'spider-plugin', 'install_path' => null, 'dev_requirement' => false],
        ]));

        self::assertSame([AlphaPlugin::class], self::classes($discovery->discover()));
    }

    public function test_the_root_package_is_counted_once(): void
    {
        $root = $this->plugin('example/root-plugin', AlphaPlugin::class);
        $installed = self::installed(['example/root-plugin' => $root]);
        $installed['root'] = ['name' => 'example/root-plugin'] + $root;

        self::assertSame([AlphaPlugin::class], self::classes((new ComposerPluginDiscovery($installed))->discover()));
    }

    public function test_plugins_come_back_in_package_name_order_whatever_the_listing_order(): void
    {
        $packages = [
            'zeta/plugin' => $this->plugin('zeta/plugin', AlphaPlugin::class),
            'acme/plugin' => $this->plugin('acme/plugin', GammaPlugin::class),
            'acme/plugin-extra' => $this->plugin('acme/plugin-extra', BetaPlugin::class),
        ];

        foreach (self::permutations(array_keys($packages)) as $order) {
            $versions = [];
            foreach ($order as $name) {
                $versions[$name] = $packages[$name];
            }

            self::assertSame(
                [GammaPlugin::class, BetaPlugin::class, AlphaPlugin::class],
                self::classes((new ComposerPluginDiscovery(self::installed($versions)))->discover()),
                'Listing order: ' . implode(', ', $order),
            );
        }
    }

    public function test_it_instantiates_the_fixture_plugin_package(): void
    {
        $discovery = new ComposerPluginDiscovery(self::installed([
            'example/spider-fixture-plugin' => [
                'type' => 'spider-plugin',
                'install_path' => dirname(__DIR__, 2) . '/Fixtures/Plugin/FixturePackage',
            ],
        ]));

        self::assertSame([FixturePlugin::class], self::classes($discovery->discover()));
    }

    public function test_a_constructor_with_only_optional_parameters_is_accepted(): void
    {
        $discovery = new ComposerPluginDiscovery(self::installed([
            'example/optional' => $this->plugin('example/optional', '\\' . OptionalArgumentPlugin::class),
        ]));

        self::assertSame([OptionalArgumentPlugin::class], self::classes($discovery->discover()));
    }

    public function test_a_plugin_without_an_entry_class_is_rejected(): void
    {
        $this->assertRejected(
            ['example/no-entry' => $this->package('example/no-entry', ['extra' => ['spider' => []]])],
            'Plugin package example/no-entry does not name its entry class in extra.spider.plugin',
        );
    }

    public function test_an_unknown_entry_class_is_rejected(): void
    {
        $this->assertRejected(
            ['example/unknown' => $this->plugin('example/unknown', 'Tests\\Fixtures\\Plugin\\NoSuchPlugin')],
            'Plugin package example/unknown names Tests\\Fixtures\\Plugin\\NoSuchPlugin in extra.spider.plugin, but that class cannot be loaded.',
        );
    }

    public function test_an_entry_class_that_is_not_a_plugin_is_rejected(): void
    {
        $this->assertRejected(
            ['example/not-a-plugin' => $this->plugin('example/not-a-plugin', NotAPlugin::class)],
            'Plugin package example/not-a-plugin names ' . NotAPlugin::class . ' in extra.spider.plugin, but that class does not implement Spider\\Plugin\\PluginInterface.',
        );
    }

    public function test_an_abstract_entry_class_is_rejected(): void
    {
        $this->assertRejected(
            ['example/abstract' => $this->plugin('example/abstract', AbstractFixturePlugin::class)],
            'Plugin package example/abstract names ' . AbstractFixturePlugin::class . ' in extra.spider.plugin, but that class cannot be instantiated.',
        );
    }

    public function test_an_entry_class_with_required_constructor_arguments_is_rejected(): void
    {
        $this->assertRejected(
            ['example/arguments' => $this->plugin('example/arguments', ConstructorArgumentPlugin::class)],
            'Plugin package example/arguments names ' . ConstructorArgumentPlugin::class . ' in extra.spider.plugin, but its constructor has required parameters.',
        );
    }

    public function test_two_packages_naming_the_same_class_are_rejected(): void
    {
        $this->assertRejected(
            [
                'example/second' => $this->plugin('example/second', '\\' . AlphaPlugin::class),
                'example/first' => $this->plugin('example/first', AlphaPlugin::class),
            ],
            'Plugin packages example/first and example/second both name ' . AlphaPlugin::class . ' in extra.spider.plugin',
        );
    }

    public function test_a_plugin_without_composer_json_at_its_install_path_is_rejected(): void
    {
        $this->assertRejected(
            ['example/gone' => ['type' => 'spider-plugin', 'install_path' => $this->vendor . '/composer/../example/gone']],
            'Plugin package example/gone has no composer.json at its install path.',
        );
    }

    public function test_a_malformed_composer_json_is_rejected_without_quoting_it(): void
    {
        $entry = $this->package('example/broken', []);
        file_put_contents($this->vendor . '/example/broken/composer.json', '{"extra": secret-value');

        try {
            (new ComposerPluginDiscovery(self::installed(['example/broken' => $entry])))->discover();
            self::fail('A malformed composer.json was accepted.');
        } catch (PluginException $e) {
            self::assertSame('Plugin package example/broken has a composer.json that is not a JSON object.', $e->getMessage());
        }
    }

    public function test_an_installed_array_without_a_versions_list_is_rejected(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage('the installed-packages array has no versions list');

        (new ComposerPluginDiscovery(['root' => []]))->discover();
    }

    public function test_it_reads_installed_php_from_the_vendor_directory(): void
    {
        $this->plugin('example/alpha', AlphaPlugin::class);
        $this->plugin('example/beta', BetaPlugin::class);
        // The shape Composer writes: install paths relative to vendor/composer.
        file_put_contents($this->vendor . '/composer/installed.php', <<<'PHP'
            <?php return array(
                'root' => array('name' => 'example/app', 'type' => 'project', 'install_path' => __DIR__ . '/../../', 'dev' => false),
                'versions' => array(
                    'example/beta' => array('type' => 'spider-plugin', 'install_path' => __DIR__ . '/../example/beta', 'dev_requirement' => false),
                    'example/alpha' => array('type' => 'spider-plugin', 'install_path' => __DIR__ . '/../example/alpha', 'dev_requirement' => false),
                    'example/app' => array('type' => 'project', 'install_path' => __DIR__ . '/../../', 'dev_requirement' => false),
                ),
            );
            PHP);

        self::assertSame([AlphaPlugin::class, BetaPlugin::class], self::classes(ComposerPluginDiscovery::fromVendorDir($this->vendor)->discover()));
    }

    public function test_a_missing_installed_php_is_rejected(): void
    {
        $this->expectException(PluginException::class);
        $this->expectExceptionMessage('Cannot discover plugins: ' . str_replace('\\', '/', $this->vendor) . '/composer/installed.php does not exist.');

        ComposerPluginDiscovery::fromVendorDir($this->vendor . DIRECTORY_SEPARATOR);
    }

    public function test_an_installed_php_that_returns_no_package_list_is_rejected(): void
    {
        file_put_contents($this->vendor . '/composer/installed.php', "<?php return array('root' => array());\n");

        $this->expectException(PluginException::class);
        $this->expectExceptionMessage('is not a Composer installed-packages file.');

        ComposerPluginDiscovery::fromVendorDir($this->vendor);
    }

    public function test_an_installed_php_that_does_not_parse_is_rejected(): void
    {
        file_put_contents($this->vendor . '/composer/installed.php', "<?php return array(\n");

        try {
            ComposerPluginDiscovery::fromVendorDir($this->vendor);
            self::fail('An installed.php with a syntax error was accepted.');
        } catch (PluginException $e) {
            self::assertStringEndsWith('/composer/installed.php is malformed.', $e->getMessage());
            self::assertInstanceOf(\ParseError::class, $e->getPrevious());
        }
    }

    /**
     * @param array<string, array<string, mixed>> $versions
     */
    private function assertRejected(array $versions, string $message): void
    {
        try {
            (new ComposerPluginDiscovery(self::installed($versions)))->discover();
            self::fail('Discovery accepted an invalid plugin package.');
        } catch (PluginException $e) {
            self::assertStringStartsWith($message, $e->getMessage());
        }
    }

    /**
     * Writes vendor/<name>/composer.json and returns the package's entry in
     * installed.php.
     *
     * @param array<string, mixed> $manifest
     * @return array<string, mixed>
     */
    private function package(string $name, array $manifest, string $type = 'spider-plugin'): array
    {
        $directory = $this->vendor . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $name);
        mkdir($directory, 0777, true);
        file_put_contents(
            $directory . DIRECTORY_SEPARATOR . 'composer.json',
            json_encode(['name' => $name, 'type' => $type] + $manifest, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
        );

        return [
            'pretty_version' => '1.0.0',
            'version' => '1.0.0.0',
            'reference' => null,
            'type' => $type,
            'install_path' => $this->vendor . '/composer/../' . $name,
            'aliases' => [],
            'dev_requirement' => false,
        ];
    }

    /** @return array<string, mixed> */
    private function plugin(string $name, string $class): array
    {
        return $this->package($name, ['extra' => ['spider' => ['plugin' => $class]]]);
    }

    /**
     * @param array<string, array<string, mixed>> $versions
     * @return array<string, mixed>
     */
    private static function installed(array $versions): array
    {
        return [
            'root' => ['name' => 'example/app', 'type' => 'project', 'install_path' => '/app', 'dev' => false],
            'versions' => $versions,
        ];
    }

    /**
     * @param list<object> $plugins
     * @return list<class-string>
     */
    private static function classes(array $plugins): array
    {
        return array_map(static fn (object $plugin): string => $plugin::class, $plugins);
    }

    /**
     * @param list<string> $items
     * @return list<list<string>>
     */
    private static function permutations(array $items): array
    {
        if (count($items) <= 1) {
            return [$items];
        }

        $result = [];
        foreach ($items as $index => $item) {
            $rest = $items;
            unset($rest[$index]);
            foreach (self::permutations(array_values($rest)) as $permutation) {
                $result[] = [$item, ...$permutation];
            }
        }

        return $result;
    }
}
