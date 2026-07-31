<?php

declare(strict_types=1);

namespace Spider\Security\Crypto;

/** Thrown for malformed ciphertext/signatures or a failed decrypt/verify. */
final class CryptoException extends \RuntimeException
{
}
