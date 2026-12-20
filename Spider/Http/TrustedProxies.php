<?php

declare(strict_types=1);

namespace Spider\Http;

/**
 * The proxies whose forwarding headers are believed: a list of IPv4 and IPv6
 * addresses and CIDR ranges, as configured in TRUSTED_PROXIES. An empty list
 * trusts no proxy. There is no wildcard, and a range covering every address
 * (`/0`) is rejected.
 *
 * Addresses are compared in binary. IPv4-mapped IPv6 addresses
 * (`::ffff:10.0.0.1`, as dual-stack sockets report IPv4 peers) are treated
 * as the IPv4 address they carry.
 *
 * @since 1.0.0
 */
final readonly class TrustedProxies
{
    /** @param list<array{0: string, 1: int}> $ranges Binary network address and prefix length. */
    private function __construct(private array $ranges)
    {
    }

    /** Trusts no proxy. */
    public static function none(): self
    {
        return new self([]);
    }

    /**
     * Parses a comma-separated list such as `10.0.0.0/8, 192.0.2.10, 2001:db8::/32`.
     *
     * @throws \InvalidArgumentException When an entry is not an address or a valid CIDR range;
     *                                   the message gives its position, not its text.
     */
    public static function fromString(string $csv): self
    {
        $ranges = [];
        foreach (explode(',', $csv) as $index => $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            $position = $index + 1;
            [$address, $prefix] = str_contains($entry, '/') ? explode('/', $entry, 2) : [$entry, null];

            $binary = self::toBinary($address);
            if ($binary === null) {
                throw new \InvalidArgumentException("TRUSTED_PROXIES entry {$position} is not an IP address or CIDR range.");
            }
            $maxBits = strlen($binary) * 8;
            if ($prefix === null) {
                $bits = $maxBits;
            } elseif (ctype_digit($prefix) && (int)$prefix <= $maxBits) {
                $bits = (int)$prefix;
            } else {
                throw new \InvalidArgumentException("TRUSTED_PROXIES entry {$position} has an invalid prefix length.");
            }
            if ($bits === 0) {
                throw new \InvalidArgumentException("TRUSTED_PROXIES entry {$position} would trust every address.");
            }

            $ranges[] = [$binary, $bits];
        }

        return new self($ranges);
    }

    /** Whether $ip is one of the trusted proxies. An invalid address is never trusted. */
    public function contains(string $ip): bool
    {
        $binary = self::toBinary($ip);
        if ($binary === null) {
            return false;
        }

        foreach ($this->ranges as [$network, $bits]) {
            if (strlen($network) === strlen($binary) && self::prefixMatches($network, $binary, $bits)) {
                return true;
            }
        }

        return false;
    }

    public function isEmpty(): bool
    {
        return $this->ranges === [];
    }

    /**
     * $ip in canonical text form, with an IPv4-mapped IPv6 address reduced to
     * IPv4; null when $ip is not an IP address.
     */
    public static function normalize(string $ip): ?string
    {
        $binary = self::toBinary($ip);

        return $binary === null ? null : (string)inet_ntop($binary);
    }

    private static function toBinary(string $ip): ?string
    {
        $ip = trim($ip);
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $binary = inet_pton($ip);
        if ($binary === false) {
            return null;
        }
        if (strlen($binary) === 16 && str_starts_with($binary, str_repeat("\0", 10) . "\xFF\xFF")) {
            return substr($binary, 12);
        }

        return $binary;
    }

    private static function prefixMatches(string $network, string $address, int $bits): bool
    {
        $bytes = intdiv($bits, 8);
        if (strncmp($network, $address, $bytes) !== 0) {
            return false;
        }
        $remainder = $bits % 8;
        if ($remainder === 0) {
            return true;
        }
        $mask = (0xFF << (8 - $remainder)) & 0xFF;

        return (ord($network[$bytes]) & $mask) === (ord($address[$bytes]) & $mask);
    }
}
