<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Spider\Http\LastResortErrorHandler;

final class LastResortErrorHandlerTest extends TestCase
{
    private string $errorLog = '';

    protected function setUp(): void
    {
        $this->errorLog = (string) tempnam(sys_get_temp_dir(), 'spider-last-resort-');
        ini_set('error_log', $this->errorLog);
    }

    protected function tearDown(): void
    {
        @unlink($this->errorLog);
    }

    #[RunInSeparateProcess]
    public function test_the_response_is_generic_without_debug(): void
    {
        $body = $this->handle(new LastResortErrorHandler(false), new \RuntimeException('Database password is hunter2'));

        self::assertSame('500 Internal Server Error', $body);
        self::assertStringContainsString('RuntimeException: Database password is hunter2', (string) file_get_contents($this->errorLog));
    }

    #[RunInSeparateProcess]
    public function test_debug_adds_the_exception_to_the_body(): void
    {
        $exception = new \LogicException('boom');

        $body = $this->handle(new LastResortErrorHandler(true), $exception);

        self::assertStringStartsWith('500 Internal Server Error', $body);
        self::assertStringContainsString('LogicException: boom at ' . __FILE__ . ':' . $exception->getLine(), $body);
    }

    #[RunInSeparateProcess]
    public function test_error_display_is_off_unless_debugging(): void
    {
        (new LastResortErrorHandler(false))->applyIniDefaults();
        self::assertSame('0', ini_get('display_errors'));
        self::assertSame('1', ini_get('log_errors'));

        (new LastResortErrorHandler(true))->applyIniDefaults();
        self::assertSame('1', ini_get('display_errors'));
    }

    private function handle(LastResortErrorHandler $handler, \Throwable $exception): string
    {
        ob_start();
        $handler->handle($exception);

        return (string) ob_get_clean();
    }
}
