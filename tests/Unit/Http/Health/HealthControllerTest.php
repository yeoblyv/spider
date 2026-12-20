<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Health;

use PHPUnit\Framework\TestCase;
use Spider\Database\DatabaseInterface;
use Spider\Http\Health\HealthController;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Mvc\View;
use Spider\Security\Csp\Nonce;
use Tests\Fixtures\Database\SqliteDatabase;

final class HealthControllerTest extends TestCase
{
    private function controller(DatabaseInterface $db): HealthController
    {
        $controller = new HealthController($db);
        $controller->__init(new ServerRequest('GET', new Uri('http://example.com/')), new View(sys_get_temp_dir(), new Nonce()));

        return $controller;
    }

    private function alwaysFailingDatabase(): DatabaseInterface
    {
        return new class () implements DatabaseInterface {
            use \Spider\Database\TransactionalTrait;
            public function query(string $sql, array $params = []): \PDOStatement
            {
                throw new \RuntimeException('database is down');
            }
            public function lastInsertId(): string
            {
                throw new \RuntimeException('not used by this test');
            }
            public function beginTransaction(): bool
            {
                throw new \RuntimeException('not used by this test');
            }
            public function commit(): bool
            {
                throw new \RuntimeException('not used by this test');
            }
            public function rollBack(): bool
            {
                throw new \RuntimeException('not used by this test');
            }
            public function inTransaction(): bool
            {
                return false;
            }
        };
    }

    public function test_health_reports_ok_without_touching_the_database(): void
    {
        // A DatabaseInterface that throws on any query — health() must never call it.
        $response = $this->controller($this->alwaysFailingDatabase())->health(new ServerRequest('GET', new Uri('http://example.com/')));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['status' => 'ok'], json_decode((string)$response->getBody(), true));
    }

    public function test_ready_reports_ok_when_the_database_answers(): void
    {
        $response = $this->controller(new SqliteDatabase())->ready(new ServerRequest('GET', new Uri('http://example.com/')));

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('ok', $body['status']);
        self::assertSame('ok', $body['checks']['database']);
    }

    public function test_ready_reports_unavailable_when_the_database_fails(): void
    {
        $response = $this->controller($this->alwaysFailingDatabase())->ready(new ServerRequest('GET', new Uri('http://example.com/')));

        self::assertSame(503, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame('unavailable', $body['status']);
        self::assertSame('unavailable', $body['checks']['database']);
    }
}
