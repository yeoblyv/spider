<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin;

/** Has the plugin methods but does not implement PluginInterface. */
final class NotAPlugin
{
    public function register(): void
    {
    }

    public function boot(): void
    {
    }
}
