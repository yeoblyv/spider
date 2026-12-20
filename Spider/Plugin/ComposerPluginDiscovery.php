<?php

declare(strict_types=1);

namespace Spider\Plugin;

/**
 * Finds the plugins among the installed Composer packages: every package of
 * type `spider-plugin` whose composer.json names its entry class in
 * `extra.spider.plugin`.
 *
 * It reads the array Composer writes to vendor/composer/installed.php
 * (Composer 2.1 or later) and each plugin's composer.json, and writes
 * nothing. Plugins come back sorted by package name, so the order does not
 * depend on how Composer listed them.
 *
 * @since 1.0.0
 */
final class ComposerPluginDiscovery
{
    private const PLUGIN_TYPE = 'spider-plugin';

    /**
     * @param array<mixed> $installed The array vendor/composer/installed.php returns.
     */
    public function __construct(private readonly array $installed)
    {
    }

    /**
     * Read the installed packages of the application whose Composer vendor
     * directory is $vendorDir.
     *
     * @param string $vendorDir The directory that holds composer/installed.php.
     *
     * @throws PluginException When vendor/composer/installed.php is missing or malformed.
     */
    public static function fromVendorDir(string $vendorDir): self
    {
        $file = rtrim($vendorDir, '/\\') . DIRECTORY_SEPARATOR . 'composer' . DIRECTORY_SEPARATOR . 'installed.php';
        $shown = str_replace('\\', '/', $file);
        if (!is_file($file)) {
            throw new PluginException("Cannot discover plugins: {$shown} does not exist. Run composer install.");
        }

        try {
            $installed = require $file;
        } catch (\Throwable $e) {
            throw new PluginException("Cannot discover plugins: {$shown} is malformed.", 0, $e);
        }
        if (!is_array($installed) || !is_array($installed['versions'] ?? null)) {
            throw new PluginException("Cannot discover plugins: {$shown} is not a Composer installed-packages file.");
        }

        return new self($installed);
    }

    /**
     * Instantiate the entry class of every installed plugin, in package-name
     * order. Every plugin is checked before any is instantiated.
     *
     * Packages that Composer only replaces or provides, and metapackages,
     * have no install path and are skipped. The root package is listed
     * once, like any other package.
     *
     * @return list<PluginInterface>
     *
     * @throws PluginException When a plugin package does not name its entry
     *                         class, the class cannot be loaded, does not
     *                         implement PluginInterface or needs constructor
     *                         arguments, or two packages name the same class.
     */
    public function discover(): array
    {
        $versions = $this->installed['versions'] ?? null;
        if (!is_array($versions)) {
            throw new PluginException('Cannot discover plugins: the installed-packages array has no versions list.');
        }

        $installPaths = [];
        foreach ($versions as $name => $package) {
            if (!is_array($package) || ($package['type'] ?? null) !== self::PLUGIN_TYPE) {
                continue;
            }
            $installPath = $package['install_path'] ?? null;
            if (is_string($installPath) && $installPath !== '') {
                $installPaths[(string) $name] = $installPath;
            }
        }
        uksort($installPaths, static fn (int|string $a, int|string $b): int => strcmp((string) $a, (string) $b));

        /** @var array<string, class-string<PluginInterface>> $classes package name => entry class */
        $classes = [];
        /** @var array<string, string> $owners lower-case class name => package name */
        $owners = [];
        foreach ($installPaths as $name => $installPath) {
            $class = $this->entryClass((string) $name, $installPath);
            $key = strtolower($class);
            if (isset($owners[$key])) {
                throw new PluginException("Plugin packages {$owners[$key]} and {$name} both name {$class} in extra.spider.plugin; a plugin class can be loaded once.");
            }
            $owners[$key] = (string) $name;
            $classes[(string) $name] = $class;
        }

        $plugins = [];
        foreach ($classes as $class) {
            $plugins[] = new $class();
        }

        return $plugins;
    }

    /**
     * @return class-string<PluginInterface>
     *
     * @throws PluginException
     */
    private function entryClass(string $name, string $installPath): string
    {
        $directory = realpath($installPath);
        $manifestFile = $directory === false ? false : $directory . DIRECTORY_SEPARATOR . 'composer.json';
        if ($manifestFile === false || !is_file($manifestFile)) {
            throw new PluginException("Plugin package {$name} has no composer.json at its install path. Run composer install.");
        }

        $manifest = json_decode((string) file_get_contents($manifestFile), true);
        if (!is_array($manifest)) {
            throw new PluginException("Plugin package {$name} has a composer.json that is not a JSON object.");
        }

        $class = $manifest['extra']['spider']['plugin'] ?? null;
        if (!is_string($class) || trim($class, ' \\') === '') {
            throw new PluginException("Plugin package {$name} does not name its entry class in extra.spider.plugin of its composer.json.");
        }
        $class = ltrim($class, '\\');

        if (!class_exists($class)) {
            throw new PluginException("Plugin package {$name} names {$class} in extra.spider.plugin, but that class cannot be loaded.");
        }

        $reflection = new \ReflectionClass($class);
        if (!$reflection->implementsInterface(PluginInterface::class)) {
            throw new PluginException("Plugin package {$name} names {$class} in extra.spider.plugin, but that class does not implement " . PluginInterface::class . '.');
        }
        if (!$reflection->isInstantiable()) {
            throw new PluginException("Plugin package {$name} names {$class} in extra.spider.plugin, but that class cannot be instantiated.");
        }
        $constructor = $reflection->getConstructor();
        if ($constructor !== null && $constructor->getNumberOfRequiredParameters() > 0) {
            throw new PluginException("Plugin package {$name} names {$class} in extra.spider.plugin, but its constructor has required parameters.");
        }

        /** @var class-string<PluginInterface> $entry */
        $entry = $reflection->getName();

        return $entry;
    }
}
