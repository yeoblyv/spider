<?php

declare(strict_types=1);

namespace Spider\Plugin;

use Spider\Container\ContainerInterface;

/**
 * Runs the two plugin phases in order: register() on every plugin, then
 * boot() on every plugin, each phase once.
 *
 * Because no plugin boots before every plugin has registered, a plugin's
 * boot() can use a service that a plugin later in the list binds.
 *
 * @since 1.0.0
 */
final class PluginManager
{
    /** @var list<PluginInterface> */
    private readonly array $plugins;
    private bool $registered = false;
    private bool $booted = false;

    /**
     * @param list<PluginInterface> $plugins In the order both phases run,
     *        usually {@see ComposerPluginDiscovery::discover()}.
     *
     * @throws \InvalidArgumentException When an entry is not a PluginInterface.
     */
    public function __construct(array $plugins)
    {
        foreach ($plugins as $plugin) {
            if (!$plugin instanceof PluginInterface) {
                throw new \InvalidArgumentException('Every plugin must implement ' . PluginInterface::class . '.');
            }
        }
        $this->plugins = array_values($plugins);
    }

    /**
     * Call register() on every plugin, in order.
     *
     * @throws \LogicException When the plugins were already registered.
     */
    public function register(ContainerInterface $container): void
    {
        if ($this->registered) {
            throw new \LogicException('Plugins are already registered.');
        }
        $this->registered = true;

        foreach ($this->plugins as $plugin) {
            $plugin->register($container);
        }
    }

    /**
     * Call boot() on every plugin, in order.
     *
     * @throws \LogicException When the plugins were not registered yet, or
     *                         were already booted.
     */
    public function boot(ContainerInterface $container): void
    {
        if (!$this->registered) {
            throw new \LogicException('Plugins must be registered before they boot.');
        }
        if ($this->booted) {
            throw new \LogicException('Plugins are already booted.');
        }
        $this->booted = true;

        foreach ($this->plugins as $plugin) {
            $plugin->boot($container);
        }
    }

    /**
     * The plugins, in the order both phases run.
     *
     * @return list<PluginInterface>
     */
    public function plugins(): array
    {
        return $this->plugins;
    }
}
