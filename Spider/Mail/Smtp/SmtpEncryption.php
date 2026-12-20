<?php

declare(strict_types=1);

namespace Spider\Mail\Smtp;

/**
 * How {@see SmtpMailer} protects its connection to the SMTP server.
 *
 * `Tls` is implicit TLS, the port-465 style. Some other frameworks use the
 * name "tls" for STARTTLS on port 587, which is `StartTls` here.
 */
enum SmtpEncryption
{
    /** Plaintext connection, no TLS at all. */
    case None;
    /** Implicit TLS from the first byte (the classic port-465 style). */
    case Tls;
    /** Plaintext connection upgraded to TLS via the STARTTLS command (the port-587 style). */
    case StartTls;

    /**
     * Parses a MAIL_ENCRYPTION setting, ignoring case and surrounding whitespace.
     *
     * `starttls` and an empty value give StartTls, `tls` and `ssl` give
     * implicit Tls, and `none` gives None. The exception message names the
     * accepted values, never the received one.
     *
     * @throws \InvalidArgumentException When $value is none of those.
     * @since 1.0.0
     */
    public static function fromString(string $value): self
    {
        return match (strtolower(trim($value))) {
            '', 'starttls' => self::StartTls,
            'tls', 'ssl' => self::Tls,
            'none' => self::None,
            default => throw new \InvalidArgumentException('MAIL_ENCRYPTION must be one of: starttls, tls, ssl, none.'),
        };
    }
}
