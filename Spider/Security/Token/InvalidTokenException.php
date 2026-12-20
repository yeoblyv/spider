<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * The token is unknown, or it is not of the kind the operation needs (for
 * example an access token presented for rotation).
 *
 * @since 1.0.0
 */
final class InvalidTokenException extends TokenException
{
}
