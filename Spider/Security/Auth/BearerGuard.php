<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Psr\Http\Message\ServerRequestInterface;
use Spider\Security\Token\TokenServiceInterface;

/** Authenticates from an `Authorization: Bearer <token>` header. */
final class BearerGuard extends AbstractTokenGuard
{
    public function __construct(
        private readonly ServerRequestInterface $request,
        TokenServiceInterface $tokens,
        CredentialStoreInterface $credentials,
    ) {
        parent::__construct($tokens, $credentials);
    }

    protected function extractToken(): ?string
    {
        $header = $this->request->getHeaderLine('Authorization');

        return str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    }
}
