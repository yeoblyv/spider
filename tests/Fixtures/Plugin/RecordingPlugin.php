<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

use Spider\Container\ContainerInterface;
use Spider\Plugin\PluginInterface;

/** Logs each phase as "<phase> <name>" and then runs an optional callback for it. */
final class RecordingPlugin implements PluginInterface
{
    /**
     * @param \ArrayObject<int, string> $log
     * @param (\Closure(ContainerInterface): void)|null $onRegister
     * @param (\Closure(ContainerInterface): void)|null $onBoot
     */
    public function __construct(
        private readonly string $name,
        private readonly \ArrayObject $log,
        private readonly ?\Closure $onRegister = null,
        private readonly ?\Closure $onBoot = null,
    ) {
    }

    public function register(ContainerInterface $container): void
    {
        $this->log[] = "register {$this->name}";
        if ($this->onRegister !== null) {
            ($this->onRegister)($container);
        }
    }

    public function boot(ContainerInterface $container): void
    {
        $this->log[] = "boot {$this->name}";
        if ($this->onBoot !== null) {
            ($this->onBoot)($container);
        }
    }
}
