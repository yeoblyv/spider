<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Audit;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Spider\Security\Audit\Psr3AuditLogger;
use Tests\Fixtures\Security\Auth\TestIdentity;

/** A context value with __toString(), for exercising Psr3AuditLogger's context sanitization. */
final class StringableContextValue
{
    public function __toString(): string
    {
        return 'dummy_object_string';
    }
}

/** A context value with no __toString(), falling back to its class name during sanitization. */
final class PlainContextValue
{
}

final class Psr3AuditLoggerTest extends TestCase
{
    public function test_it_logs_structured_json_and_sanitizes_context(): void
    {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())
            ->method('info')
            ->willReturnCallback(function (string $message) {
                $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR);

                self::assertSame('user.login', $data['action']);
                self::assertSame('123', $data['actor_id']);
                self::assertSame('System', $data['resource']);

                self::assertSame('dummy_object_string', $data['context']['obj1']);
                self::assertSame(PlainContextValue::class, $data['context']['obj2']);
                self::assertSame('value', $data['context']['nested']['key']);

                self::assertArrayHasKey('timestamp', $data);

                return true;
            });

        $auditLogger = new Psr3AuditLogger($logger);

        $context = [
            'obj1' => new StringableContextValue(),
            'obj2' => new PlainContextValue(),
            'nested' => ['key' => 'value'],
        ];

        $auditLogger->log('user.login', new TestIdentity(123), 'System', $context);
    }

    public function test_a_null_actor_is_logged_as_system(): void
    {
        $logger = $this->createMock(LoggerInterface::class);

        $logger->expects($this->once())
            ->method('info')
            ->willReturnCallback(function (string $message) {
                $data = json_decode($message, true, 512, JSON_THROW_ON_ERROR);

                self::assertSame('system', $data['actor_id']);

                return true;
            });

        (new Psr3AuditLogger($logger))->log('cron.run', null, 'System');
    }
}
