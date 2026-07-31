<?php

declare(strict_types=1);

namespace Spider\Container;

use Psr\Container\ContainerExceptionInterface;

/**
 * Thrown by {@see Container::get()} for a resolution failure other than a
 * missing entry: an unresolvable constructor parameter, a non-instantiable
 * class, or a circular dependency.
 */
final class ContainerException extends \RuntimeException implements ContainerExceptionInterface
{
}
