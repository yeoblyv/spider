<?php

declare(strict_types=1);

namespace Spider\Cache;

/** Thrown when a cache key violates PSR-16's reserved-character rule. */
final class InvalidArgumentException extends \InvalidArgumentException implements \Psr\SimpleCache\InvalidArgumentException
{
}
