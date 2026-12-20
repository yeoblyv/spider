<?php

declare(strict_types=1);

namespace Tests\Functional;

/**
 * The skeleton's bin/spider console, run as a separate process, and the
 * caches it warms for production: with them in place the front controller
 * must answer exactly as it does without them.
 */
final class ConsoleTest extends FunctionalTestCase
{
    public function test_an_unknown_command_exits_1_and_prints_the_command_list(): void
    {
        [$exitCode, $stdout, $stderr] = self::console(['no-such-command']);

        self::assertSame(1, $exitCode);
        self::assertStringContainsString('Unknown command: "no-such-command".', $stderr);
        self::assertStringStartsWith('Available commands:', $stdout);
    }

    public function test_warm_route_config_and_container_caches_change_no_answer(): void
    {
        // Expected status per request: web and API routes, both error
        // pipelines, CSRF, OPTIONS and a probe that needs the absent database.
        $expected = [
            'GET / HTTP/1.0' => 200,
            'GET /login HTTP/1.0' => 200,
            'GET /search HTTP/1.0' => 200,
            'GET /does-not-exist HTTP/1.0' => 404,
            'PUT /search HTTP/1.0' => 403,
            'OPTIONS /search HTTP/1.0' => 204,
            'GET /api/v1/health HTTP/1.0' => 200,
            'POST /api/v1/health HTTP/1.0' => 405,
            'GET /api/v1/ready HTTP/1.0' => 503,
        ];

        $cold = self::answers(array_keys($expected));
        self::assertSame($expected, array_map(static fn (array $answer): int => $answer['status'], $cold));

        try {
            foreach (['route:cache', 'config:cache', 'container:cache'] as $command) {
                [$exitCode, $stdout, $stderr] = self::console([$command]);
                self::assertSame(0, $exitCode, "{$command}: {$stdout}{$stderr}");
            }
            self::assertSame(['route', 'config', 'container'], self::warmCaches());

            $warm = self::answers(array_keys($expected));
        } finally {
            $cleared = [];
            foreach (['route:clear', 'config:clear', 'container:clear'] as $command) {
                $cleared[$command] = self::console([$command])[0];
            }
        }

        self::assertSame($cold, $warm);
        self::assertSame(['route:clear' => 0, 'config:clear' => 0, 'container:clear' => 0], $cleared);
        self::assertSame([], glob(self::cacheDirectory() . DIRECTORY_SEPARATOR . '*.cache') ?: []);
    }

    /**
     * Status, Allow and Content-Type of each request; bodies carry
     * per-request nonces and tokens.
     *
     * @param list<string> $requestLines
     * @return array<string, array{status: int, allow: string, type: string}>
     */
    private static function answers(array $requestLines): array
    {
        $answers = [];
        foreach ($requestLines as $requestLine) {
            $response = self::server()->rawRequest($requestLine);
            $answers[$requestLine] = [
                'status' => $response['status'],
                'allow' => $response['headers']['allow'] ?? '',
                'type' => $response['headers']['content-type'] ?? '',
            ];
        }

        return $answers;
    }
}
