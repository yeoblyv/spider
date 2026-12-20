<?php

declare(strict_types=1);

namespace Spider\Security\Crypto;

use Spider\Config\InvalidConfigurationException;

/**
 * Builds the {@see KeyRing} from configuration: the current key (APP_KEY)
 * and any previous keys still needed to read data made before a rotation
 * (APP_PREVIOUS_KEYS, comma-separated). Keys are base64, optionally written
 * with a `base64:` prefix, and must decode to at least
 * {@see KeyRing::MIN_KEY_BYTES} bytes.
 *
 * A key's version is derived from its bytes, so operators never number keys
 * by hand: moving the current key into APP_PREVIOUS_KEYS keeps its version,
 * and everything made with it stays readable.
 *
 * @since 1.0.0
 */
final class KeyRingFactory
{
    private const PREFIX = 'base64:';

    /** @throws InvalidConfigurationException When a key is missing, not base64, too short or listed twice. */
    public static function fromEnvironmentValues(
        #[\SensitiveParameter] string $appKey,
        #[\SensitiveParameter] string $previousKeys = '',
    ): KeyRing {
        $current = self::decodeKey('APP_KEY', $appKey);
        $currentVersion = self::versionOf($current);
        $keys = [$currentVersion => $current];

        foreach (explode(',', $previousKeys) as $value) {
            if (trim($value) === '') {
                continue;
            }
            $key = self::decodeKey('APP_PREVIOUS_KEYS', $value);
            $version = self::versionOf($key);
            if (isset($keys[$version])) {
                throw new InvalidConfigurationException('APP_PREVIOUS_KEYS lists a key twice or repeats APP_KEY.');
            }
            $keys[$version] = $key;
        }

        return new KeyRing($keys, $currentVersion);
    }

    /**
     * Decodes one base64 secret (an optional `base64:` prefix is allowed)
     * that must be at least {@see KeyRing::MIN_KEY_BYTES} bytes long.
     *
     * @param string $variable The setting's name, used in the error message.
     * @throws InvalidConfigurationException Naming $variable, never the value.
     */
    public static function decodeKey(string $variable, #[\SensitiveParameter] string $value): string
    {
        $value = trim($value);
        if (str_starts_with($value, self::PREFIX)) {
            $value = substr($value, strlen(self::PREFIX));
        }
        $key = $value === '' ? false : base64_decode($value, true);
        if ($key === false || strlen($key) < KeyRing::MIN_KEY_BYTES) {
            throw new InvalidConfigurationException(sprintf(
                '%s must be a base64-encoded key of at least %d bytes. Generate one with: php -r "echo base64_encode(random_bytes(32));"',
                $variable,
                KeyRing::MIN_KEY_BYTES,
            ));
        }

        return $key;
    }

    /** The version id of $key: a positive 31-bit number derived from its bytes. */
    public static function versionOf(#[\SensitiveParameter] string $key): int
    {
        $digest = hash('sha256', 'spider-key-id' . $key, true);
        $version = unpack('N', substr($digest, 0, 4))[1] & 0x7fffffff;

        return $version === 0 ? 1 : $version;
    }
}
