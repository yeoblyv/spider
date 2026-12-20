<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * The token was valid but its lifetime has ended.
 *
 * @since 1.0.0
 */
final class ExpiredTokenException extends TokenException
{
}
