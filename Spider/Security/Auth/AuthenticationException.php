<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/** Thrown by {@see GuardInterface::attempt()} on invalid credentials or lockout. */
final class AuthenticationException extends \RuntimeException
{
}
