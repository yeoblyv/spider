<?php

declare(strict_types=1);

namespace Spider\Container;

use Psr\Container\NotFoundExceptionInterface;

/**
 * Thrown by {@see Container::get()} when no entry is registered for the
 * given identifier and it cannot be autowired.
 */
final class NotFoundException extends \RuntimeException implements NotFoundExceptionInterface
{
}
