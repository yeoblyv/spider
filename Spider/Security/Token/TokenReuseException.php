<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * Thrown by {@see TokenServiceInterface::rotate()} when an already-rotated
 * (single-use) refresh token is presented again — a signal that the token
 * chain has been compromised. The entire family is revoked before this is thrown.
 *
 * @since 1.0.0 Extends {@see TokenException}.
 */
final class TokenReuseException extends TokenException
{
}
