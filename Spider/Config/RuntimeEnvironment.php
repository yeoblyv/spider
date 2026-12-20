<?php

declare(strict_types=1);

namespace Spider\Config;

use Psr\Log\LogLevel;
use Spider\Http\TrustedProxies;

/**
 * The validated runtime settings every entry point needs before it does
 * anything else: APP_ENV, APP_DEBUG and LOG_LEVEL.
 *
 * - APP_ENV must be exactly `dev` or `prod`; unset or empty refuses to boot.
 * - APP_DEBUG accepts true/false, 1/0, yes/no and on/off (any case); unset
 *   or empty means false, and debug output is never allowed in prod.
 * - LOG_LEVEL accepts the eight PSR-3 level names and the aliases warn, err,
 *   crit and emerg (any case); unset or empty means warning in prod and
 *   debug in dev.
 * - TRUSTED_PROXIES is a comma-separated list of proxy addresses and CIDR
 *   ranges whose X-Forwarded-For and X-Forwarded-Proto headers are believed;
 *   unset or empty trusts no proxy (see {@see TrustedProxies}).
 *
 * Every failure is an {@see InvalidConfigurationException} whose message
 * names the variable and the accepted values, never the received value.
 *
 * @since 1.0.0
 */
final readonly class RuntimeEnvironment
{
    private const ENVIRONMENTS = ['dev', 'prod'];

    private const LEVELS = [
        LogLevel::EMERGENCY, LogLevel::ALERT, LogLevel::CRITICAL, LogLevel::ERROR,
        LogLevel::WARNING, LogLevel::NOTICE, LogLevel::INFO, LogLevel::DEBUG,
    ];

    private const LEVEL_ALIASES = [
        'warn' => LogLevel::WARNING,
        'err' => LogLevel::ERROR,
        'crit' => LogLevel::CRITICAL,
        'emerg' => LogLevel::EMERGENCY,
    ];

    private const TRUE_VALUES = ['true', '1', 'yes', 'on'];
    private const FALSE_VALUES = ['false', '0', 'no', 'off'];

    private function __construct(
        private string $name,
        private bool $debug,
        private string $logLevel,
        private TrustedProxies $trustedProxies,
    ) {
    }

    /**
     * Validates the given variables; a missing variable may be absent, false or ''.
     *
     * @param array<string, string|false|null> $vars
     * @throws InvalidConfigurationException When a variable is missing or invalid.
     */
    public static function fromArray(array $vars): self
    {
        $read = static fn (string $name): string => is_string($vars[$name] ?? null) ? trim($vars[$name]) : '';

        $name = $read('APP_ENV');
        if (!in_array($name, self::ENVIRONMENTS, true)) {
            throw new InvalidConfigurationException('APP_ENV must be set to one of: dev, prod.');
        }

        $debugValue = $read('APP_DEBUG');
        $debug = $debugValue !== '' && self::parseBoolean('APP_DEBUG', $debugValue);
        if ($debug && $name === 'prod') {
            throw new InvalidConfigurationException('APP_DEBUG must be false when APP_ENV is prod.');
        }

        $level = strtolower($read('LOG_LEVEL'));
        if ($level === '') {
            $level = $name === 'prod' ? LogLevel::WARNING : LogLevel::DEBUG;
        }
        $level = self::LEVEL_ALIASES[$level] ?? $level;
        if (!in_array($level, self::LEVELS, true)) {
            throw new InvalidConfigurationException(
                'LOG_LEVEL must be one of: ' . implode(', ', self::LEVELS) . ' (or warn, err, crit, emerg).'
            );
        }

        try {
            $proxies = TrustedProxies::fromString($read('TRUSTED_PROXIES'));
        } catch (\InvalidArgumentException $e) {
            throw new InvalidConfigurationException($e->getMessage(), 0, $e);
        }

        return new self($name, $debug, $level, $proxies);
    }

    /**
     * Validates the variables of the current process, after a .env file was loaded.
     *
     * @throws InvalidConfigurationException When a variable is missing or invalid.
     */
    public static function fromProcessEnvironment(): self
    {
        return self::fromArray([
            'APP_ENV' => getenv('APP_ENV'),
            'APP_DEBUG' => getenv('APP_DEBUG'),
            'LOG_LEVEL' => getenv('LOG_LEVEL'),
            'TRUSTED_PROXIES' => getenv('TRUSTED_PROXIES'),
        ]);
    }

    /**
     * Parses a boolean setting written as true/false, 1/0, yes/no or on/off, in any case.
     *
     * @throws InvalidConfigurationException When $value is none of those.
     */
    public static function parseBoolean(string $variable, string $value): bool
    {
        $normalized = strtolower(trim($value));
        if (in_array($normalized, self::TRUE_VALUES, true)) {
            return true;
        }
        if (in_array($normalized, self::FALSE_VALUES, true)) {
            return false;
        }

        throw new InvalidConfigurationException("{$variable} must be one of: true, false, 1, 0, yes, no, on, off.");
    }

    /** `dev` or `prod`. */
    public function name(): string
    {
        return $this->name;
    }

    public function isProduction(): bool
    {
        return $this->name === 'prod';
    }

    /** Whether error details may be shown; never true in prod. */
    public function debug(): bool
    {
        return $this->debug;
    }

    /** A PSR-3 level name, lower case. */
    public function logLevel(): string
    {
        return $this->logLevel;
    }

    /** The proxies whose forwarding headers are believed; none when TRUSTED_PROXIES is unset. */
    public function trustedProxies(): TrustedProxies
    {
        return $this->trustedProxies;
    }
}
