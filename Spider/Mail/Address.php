<?php

declare(strict_types=1);

namespace Spider\Mail;

/**
 * An email address with an optional display name. Rejects CR/LF in either
 * field — the classic SMTP/mail-header injection vector (an attacker-supplied
 * name like "Bob\r\nBcc: attacker@evil.com" would otherwise smuggle extra
 * headers/recipients into the message once formatted into a header line).
 */
final readonly class Address
{
    public function __construct(
        public string $email,
        public ?string $name = null,
    ) {
        if (preg_match('/[\r\n]/', $email) === 1) {
            throw new \InvalidArgumentException('Email address must not contain CR/LF.');
        }
        if ($name !== null && preg_match('/[\r\n]/', $name) === 1) {
            throw new \InvalidArgumentException('Display name must not contain CR/LF.');
        }
    }
}
