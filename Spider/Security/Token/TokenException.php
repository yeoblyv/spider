<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * A presented token was rejected. Error middleware answers every subclass
 * with 401, without revealing which check failed.
 *
 * @since 1.0.0
 */
abstract class TokenException extends \RuntimeException
{
}
