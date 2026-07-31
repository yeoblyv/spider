<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

/** Thrown by {@see Gate::authorize()} when the current identity is not permitted the action. */
final class AuthorizationException extends \RuntimeException
{
}
