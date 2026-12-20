<?php

declare(strict_types=1);

namespace Tests\Integration\Skeleton;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Spider\Config\InvalidConfigurationException;
use Spider\Container\Container;
use Spider\Security\Auth\Throttle\Throttler;
use Spider\Security\Authorization\Gate;
use Spider\Security\Crypto\CryptoInterface;
use Spider\Security\Crypto\KeyRing;
use Spider\Security\Crypto\KeyRingFactory;
use Spider\Security\Password\PasswordHasherInterface;
use Spider\Security\Token\TokenServiceInterface;
use Tests\Functional\Support\SkeletonApp;

/**
 * The skeleton's bootstrap builds the key ring from APP_KEY and binds the
 * security services. Each test runs in its own process, because the
 * bootstrap reads and loads process environment variables.
 */
final class SecurityServicesContainerTest extends TestCase
{
    /** @param array<string, string> $env */
    private function boot(array $env): Container
    {
        foreach (['APP_ENV' => 'prod', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'warning'] + $env as $name => $value) {
            putenv("{$name}={$value}");
        }

        /** @var Container $container */
        $container = require SkeletonApp::root() . '/bootstrap.php';

        return $container;
    }

    #[RunInSeparateProcess]
    public function test_the_security_services_are_shared_container_services(): void
    {
        $container = $this->boot(['APP_KEY' => base64_encode(str_repeat('k', 32)), 'APP_PREVIOUS_KEYS' => base64_encode(str_repeat('o', 32))]);

        self::assertSame(KeyRingFactory::versionOf(str_repeat('k', 32)), $container->get(KeyRing::class)->currentVersion());
        self::assertCount(2, $container->get(KeyRing::class)->versions());
        self::assertInstanceOf(CryptoInterface::class, $container->get(CryptoInterface::class));
        self::assertInstanceOf(TokenServiceInterface::class, $container->get(TokenServiceInterface::class));
        self::assertInstanceOf(Throttler::class, $container->get(Throttler::class));
        self::assertSame($container->get(Gate::class), $container->get(Gate::class));
    }

    #[RunInSeparateProcess]
    public function test_the_password_hasher_needs_its_own_pepper(): void
    {
        $container = $this->boot(['APP_KEY' => base64_encode(str_repeat('k', 32)), 'APP_PEPPER' => 'short']);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('APP_PEPPER');
        $container->get(PasswordHasherInterface::class);
    }

    #[RunInSeparateProcess]
    public function test_the_password_hasher_is_built_from_a_valid_pepper(): void
    {
        $container = $this->boot(['APP_KEY' => base64_encode(str_repeat('k', 32)), 'APP_PEPPER' => base64_encode(str_repeat('p', 32))]);

        self::assertInstanceOf(PasswordHasherInterface::class, $container->get(PasswordHasherInterface::class));
    }

    #[RunInSeparateProcess]
    public function test_boot_stops_without_a_valid_app_key(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('APP_KEY');

        $this->boot(['APP_KEY' => base64_encode(str_repeat('s', 16))]);
    }
}
