<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/** A minimal authenticated subject. An application's user model implements this to work with Guards, TokenService, and Policy. */
interface Identity
{
    public function id(): int|string;
}
