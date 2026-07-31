<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/**
 * Thrown by {@see TokenServiceInterface::rotate()} when an already-rotated
 * (single-use) refresh token is presented again — a signal that the token
 * chain has been compromised. The entire family is revoked before this is thrown.
 */
final class TokenReuseException extends \RuntimeException
{
}
