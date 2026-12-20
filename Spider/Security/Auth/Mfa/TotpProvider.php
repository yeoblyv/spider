<?php

declare(strict_types=1);

namespace Spider\Security\Auth\Mfa;

use Psr\Clock\ClockInterface;
use Spider\Security\Auth\Identity;

/**
 * RFC 6238 TOTP (the "TOTP first" default from auth-toolkit-spec.md A5's
 * open decision), hand-rolled with PHP's built-in hash_hmac() rather than a
 * third-party 2FA package — the same "build the primitive" choice already
 * made for the queue drivers, the SMTP mailer, and S3's SigV4Signer. Its
 * HOTP core is verified against RFC 6238 Appendix B's own test vectors.
 *
 * verify() checks a window of steps around "now" (±$window, one step each
 * side by default) to tolerate clock drift between the server and the
 * user's authenticator app — RFC 6238 §5.2 recommends allowing this.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class TotpProvider implements MfaProviderInterface
{
    public function __construct(
        private readonly TotpSecretRepositoryInterface $secrets,
        private readonly ClockInterface $clock,
        private readonly int $digits = 6,
        private readonly int $stepSeconds = 30,
        private readonly int $window = 1,
    ) {
    }

    public function isEnrolled(Identity $identity): bool
    {
        return $this->secrets->secretFor($identity) !== null;
    }

    public function verify(Identity $identity, string $token): bool
    {
        $secret = $this->secrets->secretFor($identity);
        if ($secret === null) {
            return false;
        }

        $counter = intdiv($this->clock->now()->getTimestamp(), $this->stepSeconds);

        for ($offset = -$this->window; $offset <= $this->window; $offset++) {
            if (hash_equals($this->code($secret, $counter + $offset), $token)) {
                return true;
            }
        }

        return false;
    }

    /** A fresh, random base32-encoded secret for an application to persist via {@see TotpSecretRepositoryInterface} and show the user for provisioning. */
    public static function generateSecret(int $bytes = 20): string
    {
        return Base32::encode(random_bytes($bytes));
    }

    private function code(string $base32Secret, int $counter): string
    {
        $hash = hash_hmac('sha1', pack('J', $counter), Base32::decode($base32Secret), true);
        $offset = ord($hash[19]) & 0x0F;

        $binary = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string)($binary % (10 ** $this->digits)), $this->digits, '0', STR_PAD_LEFT);
    }
}
