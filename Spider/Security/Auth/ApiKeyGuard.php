<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

use Psr\Http\Message\ServerRequestInterface;
use Spider\Security\Token\TokenKind;
use Spider\Security\Token\TokenServiceInterface;

/** Authenticates from a header carrying the opaque token directly (default `X-Api-Key`), for machine-to-machine callers. */
final class ApiKeyGuard extends AbstractTokenGuard
{
    /** @param list<TokenKind> $acceptedKinds Token kinds this guard authenticates; access tokens by default. */
    public function __construct(
        private readonly ServerRequestInterface $request,
        TokenServiceInterface $tokens,
        CredentialStoreInterface $credentials,
        private readonly string $headerName = 'X-Api-Key',
        array $acceptedKinds = [TokenKind::Access],
    ) {
        parent::__construct($tokens, $credentials, $acceptedKinds);
    }

    protected function extractToken(): ?string
    {
        $value = $this->request->getHeaderLine($this->headerName);

        return $value === '' ? null : $value;
    }
}
