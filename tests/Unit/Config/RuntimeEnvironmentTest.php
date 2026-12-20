<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Config\InvalidConfigurationException;
use Spider\Config\RuntimeEnvironment;

final class RuntimeEnvironmentTest extends TestCase
{
    public function test_a_valid_production_environment(): void
    {
        $runtime = RuntimeEnvironment::fromArray(['APP_ENV' => 'prod', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'error']);

        self::assertSame('prod', $runtime->name());
        self::assertTrue($runtime->isProduction());
        self::assertFalse($runtime->debug());
        self::assertSame('error', $runtime->logLevel());
    }

    public function test_a_valid_development_environment_with_debug(): void
    {
        $runtime = RuntimeEnvironment::fromArray(['APP_ENV' => ' dev ', 'APP_DEBUG' => 'On']);

        self::assertSame('dev', $runtime->name());
        self::assertFalse($runtime->isProduction());
        self::assertTrue($runtime->debug());
    }

    /** @return iterable<string, array{string|false|null}> */
    public static function invalidEnvironments(): iterable
    {
        yield 'unset' => [null];
        yield 'false from getenv' => [false];
        yield 'empty' => [''];
        yield 'production' => ['production'];
        yield 'capitalized' => ['Prod'];
        yield 'staging' => ['staging'];
    }

    #[DataProvider('invalidEnvironments')]
    public function test_a_missing_or_unknown_app_env_refuses_to_boot(string|false|null $value): void
    {
        $this->assertRejected(['APP_ENV' => $value], 'APP_ENV must be set to one of: dev, prod.', $value);
    }

    /** @return iterable<string, array{string, bool}> */
    public static function booleans(): iterable
    {
        foreach (['true', 'TRUE', '1', 'yes', 'on'] as $value) {
            yield $value => [$value, true];
        }
        foreach (['false', 'False', '0', 'no', 'off'] as $value) {
            yield $value => [$value, false];
        }
    }

    #[DataProvider('booleans')]
    public function test_app_debug_accepts_the_usual_boolean_spellings(string $value, bool $expected): void
    {
        self::assertSame($expected, RuntimeEnvironment::fromArray(['APP_ENV' => 'dev', 'APP_DEBUG' => $value])->debug());
        self::assertSame($expected, RuntimeEnvironment::parseBoolean('FLAG', $value));
    }

    public function test_an_unset_or_empty_app_debug_means_false(): void
    {
        self::assertFalse(RuntimeEnvironment::fromArray(['APP_ENV' => 'dev'])->debug());
        self::assertFalse(RuntimeEnvironment::fromArray(['APP_ENV' => 'dev', 'APP_DEBUG' => ''])->debug());
    }

    public function test_an_unknown_app_debug_value_refuses_to_boot(): void
    {
        $this->assertRejected(['APP_ENV' => 'dev', 'APP_DEBUG' => 'maybe'], 'APP_DEBUG must be one of: true, false, 1, 0, yes, no, on, off.', 'maybe');
    }

    public function test_debug_output_is_never_allowed_in_production(): void
    {
        $this->assertRejected(['APP_ENV' => 'prod', 'APP_DEBUG' => 'true'], 'APP_DEBUG must be false when APP_ENV is prod.', null);
    }

    /** @return iterable<string, array{string, string}> */
    public static function logLevels(): iterable
    {
        yield 'upper case' => ['WARNING', 'warning'];
        yield 'alias warn' => ['warn', 'warning'];
        yield 'alias err' => ['err', 'error'];
        yield 'alias crit' => ['crit', 'critical'];
        yield 'alias emerg' => ['emerg', 'emergency'];
        yield 'padded' => [' info ', 'info'];
    }

    #[DataProvider('logLevels')]
    public function test_log_level_names_are_normalized(string $value, string $expected): void
    {
        self::assertSame($expected, RuntimeEnvironment::fromArray(['APP_ENV' => 'dev', 'LOG_LEVEL' => $value])->logLevel());
    }

    public function test_the_default_log_level_depends_on_the_environment(): void
    {
        self::assertSame('warning', RuntimeEnvironment::fromArray(['APP_ENV' => 'prod'])->logLevel());
        self::assertSame('debug', RuntimeEnvironment::fromArray(['APP_ENV' => 'dev', 'LOG_LEVEL' => ''])->logLevel());
    }

    public function test_an_unknown_log_level_refuses_to_boot(): void
    {
        $this->assertRejected(['APP_ENV' => 'dev', 'LOG_LEVEL' => 'verbose'], 'LOG_LEVEL must be one of:', 'verbose');
    }

    public function test_the_process_environment_is_read(): void
    {
        $previous = ['APP_ENV' => getenv('APP_ENV'), 'APP_DEBUG' => getenv('APP_DEBUG'), 'LOG_LEVEL' => getenv('LOG_LEVEL')];
        putenv('APP_ENV=prod');
        putenv('APP_DEBUG=0');
        putenv('LOG_LEVEL=notice');
        try {
            $runtime = RuntimeEnvironment::fromProcessEnvironment();
        } finally {
            foreach ($previous as $name => $value) {
                putenv($value === false ? $name : "{$name}={$value}");
            }
        }

        self::assertSame('prod', $runtime->name());
        self::assertSame('notice', $runtime->logLevel());
    }

    /** @param array<string, string|false|null> $vars */
    private function assertRejected(array $vars, string $message, string|false|null $received): void
    {
        try {
            RuntimeEnvironment::fromArray($vars);
            self::fail('The environment should have been rejected.');
        } catch (InvalidConfigurationException $e) {
            self::assertStringStartsWith($message, $e->getMessage());
            if (is_string($received) && $received !== '') {
                self::assertStringNotContainsString($received, $e->getMessage());
            }
        }
    }

    public function test_trusted_proxies_are_read_and_empty_means_none(): void
    {
        $runtime = RuntimeEnvironment::fromArray(['APP_ENV' => 'prod', 'TRUSTED_PROXIES' => '10.0.0.0/8, 2001:db8::/32']);

        self::assertTrue($runtime->trustedProxies()->contains('10.1.2.3'));
        self::assertTrue(RuntimeEnvironment::fromArray(['APP_ENV' => 'prod'])->trustedProxies()->isEmpty());
    }

    public function test_an_invalid_trusted_proxy_refuses_to_boot(): void
    {
        $this->assertRejected(['APP_ENV' => 'prod', 'TRUSTED_PROXIES' => '10.0.0.1, not-an-ip'], 'TRUSTED_PROXIES entry 2', 'not-an-ip');
    }
}
