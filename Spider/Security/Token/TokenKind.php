<?php

declare(strict_types=1);

namespace Spider\Security\Token;

/** Access tokens authenticate requests directly; refresh tokens exist only to be rotated via {@see TokenServiceInterface::rotate()}. */
enum TokenKind: string
{
    case Access = 'access';
    case Refresh = 'refresh';
}
