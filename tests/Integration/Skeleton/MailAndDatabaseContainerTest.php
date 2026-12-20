<?php

declare(strict_types=1);

namespace Tests\Integration\Skeleton;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Spider\Config\InvalidConfigurationException;
use Spider\Container\Container;
use Spider\Database\DatabaseInterface;
use Spider\Database\MySQL\Connection;
use Spider\Database\MySQL\ConnectionOptions;
use Spider\Mail\MailerInterface;
use Spider\Mail\Smtp\SmtpEncryption;
use Spider\Mail\Smtp\SmtpMailer;
use Tests\Functional\Support\SkeletonApp;

/**
 * The skeleton's bootstrap reads the SMTP and MySQL transport settings from
 * the environment. Each test runs in its own process, because the bootstrap
 * reads and loads process environment variables. Nothing connects: both
 * services open their connection on first use.
 */
final class MailAndDatabaseContainerTest extends TestCase
{
    private const UNSET = [
        'MAIL_HOST' => '',
        'MAIL_ENCRYPTION' => '',
        'MAIL_USERNAME' => '',
        'MAIL_PASSWORD' => '',
        'DB_SOCKET' => '',
        'DB_SSL_CA' => '',
        'DB_SSL_VERIFY' => '',
        'DB_PERSISTENT' => '',
    ];

    /** @param array<string, string> $env */
    private function boot(array $env): Container
    {
        $base = ['APP_ENV' => 'prod', 'APP_DEBUG' => 'false', 'LOG_LEVEL' => 'warning', 'APP_KEY' => base64_encode(str_repeat('k', 32))];
        foreach (array_merge($base, self::UNSET, $env) as $name => $value) {
            putenv("{$name}={$value}");
        }

        /** @var Container $container */
        $container = require SkeletonApp::root() . '/bootstrap.php';

        return $container;
    }

    #[RunInSeparateProcess]
    public function test_an_unknown_mail_encryption_is_rejected(): void
    {
        $container = $this->boot(['MAIL_HOST' => 'smtp.example.com', 'MAIL_ENCRYPTION' => 'bogus']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MAIL_ENCRYPTION');
        $container->get(MailerInterface::class);
    }

    #[RunInSeparateProcess]
    public function test_the_mailer_uses_starttls_unless_configured_otherwise(): void
    {
        $container = $this->boot(['MAIL_HOST' => 'smtp.example.com']);

        $mailer = $container->get(MailerInterface::class);

        self::assertInstanceOf(SmtpMailer::class, $mailer);
        self::assertSame(SmtpEncryption::StartTls, (new \ReflectionProperty(SmtpMailer::class, 'encryption'))->getValue($mailer));
    }

    #[RunInSeparateProcess]
    public function test_the_database_uses_tcp_without_tls_or_persistence_by_default(): void
    {
        $container = $this->boot([]);

        self::assertEquals(new ConnectionOptions(), $this->connectionOptions($container));
    }

    #[RunInSeparateProcess]
    public function test_the_database_transport_options_come_from_the_environment(): void
    {
        $container = $this->boot([
            'DB_SOCKET' => '/run/mysqld/mysqld.sock',
            'DB_SSL_CA' => '/etc/mysql/ca.pem',
            'DB_SSL_VERIFY' => 'no',
            'DB_PERSISTENT' => 'Yes',
        ]);

        self::assertEquals(
            new ConnectionOptions('/run/mysqld/mysqld.sock', '/etc/mysql/ca.pem', false, true),
            $this->connectionOptions($container),
        );
    }

    #[RunInSeparateProcess]
    public function test_an_invalid_database_flag_is_rejected(): void
    {
        $container = $this->boot(['DB_PERSISTENT' => 'sometimes']);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('DB_PERSISTENT');
        $container->get(DatabaseInterface::class);
    }

    private function connectionOptions(Container $container): ConnectionOptions
    {
        $db = $container->get(DatabaseInterface::class);
        self::assertInstanceOf(Connection::class, $db);

        $options = (new \ReflectionProperty(Connection::class, 'options'))->getValue($db);
        self::assertInstanceOf(ConnectionOptions::class, $options);

        return $options;
    }
}
