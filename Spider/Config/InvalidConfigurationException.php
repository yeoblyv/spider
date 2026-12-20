<?php

declare(strict_types=1);

namespace Spider\Config;

/**
 * The runtime configuration is missing or invalid, so the application must
 * not start. The message names the variable and the accepted values, never
 * the value that was received, which may be a secret.
 *
 * @since 1.0.0
 */
final class InvalidConfigurationException extends \RuntimeException
{
}
