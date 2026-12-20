<?php

declare(strict_types=1);

namespace Spider\Plugin;

/**
 * An installed plugin cannot be loaded, so the application must not start.
 * The message names the package and what is wrong with it, never the
 * contents of a file it read.
 *
 * @since 1.0.0
 */
final class PluginException extends \RuntimeException
{
}
