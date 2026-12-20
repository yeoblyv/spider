<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

/**
 * RFC 4648 base32 — encodes a raw TOTP secret into the alphanumeric form
 * authenticator apps expect for manual entry/QR provisioning, hand-rolled
 * since PHP has no built-in base32 codec (base64/hex only).
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class Base32
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            $output .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        }

        return $output;
    }

    /** @throws \InvalidArgumentException When $data contains a character outside the base32 alphabet. */
    public static function decode(string $data): string
    {
        $data = rtrim(strtoupper($data), '=');
        $bits = '';

        foreach (str_split($data) as $char) {
            $pos = strpos(self::ALPHABET, $char);
            if ($pos === false) {
                throw new \InvalidArgumentException("Invalid base32 character: \"{$char}\".");
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr(bindec($byte));
            }
        }

        return $output;
    }
}
