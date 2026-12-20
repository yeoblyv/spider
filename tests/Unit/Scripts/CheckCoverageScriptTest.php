<?php

declare(strict_types=1);

namespace Tests\Unit\Scripts;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CheckCoverageScriptTest extends TestCase
{
    private const SCRIPT = __DIR__ . '/../../../scripts/check_coverage.php';
    private const FIXTURES = __DIR__ . '/../../Fixtures/Coverage/';

    /** @return iterable<string, array{list<string>, string, int, string}> */
    public static function cases(): iterable
    {
        $valid = (string) file_get_contents(self::FIXTURES . 'clover-pass.xml');

        yield 'exact threshold' => [['80'], $valid, 0, '80.00% (8000/10000). Required: 80%. PASS'];
        yield 'below threshold' => [['80'], (string) file_get_contents(self::FIXTURES . 'clover-fail.xml'), 1, '79.99% (7999/10000). Required: 80%. FAIL'];
        yield 'covered exceeds total' => [['80'], (string) file_get_contents(self::FIXTURES . 'clover-invalid.xml'), 2, 'invalid or empty statement counts'];
        yield 'missing metrics' => [['80'], '<coverage><project/></coverage>', 2, 'Expected a Clover coverage report'];
        yield 'zero statements' => [['80'], '<coverage><project><metrics statements="0" coveredstatements="0"/></project></coverage>', 2, 'invalid or empty statement counts'];
        yield 'non XML' => [['80'], 'not XML', 2, 'Expected a Clover coverage report'];
        yield 'missing argument' => [[], $valid, 2, 'Usage:'];
        yield 'extra argument' => [['80', '90'], $valid, 2, 'Usage:'];
        yield 'zero threshold' => [['0'], $valid, 2, 'Usage:'];
        yield 'threshold over 100' => [['101'], $valid, 2, 'Usage:'];
    }

    /** @param list<string> $arguments */
    #[DataProvider('cases')]
    public function test_the_coverage_gate_reports_pass_fail_or_invalid_input(
        array $arguments,
        string $report,
        int $expectedExit,
        string $expectedOutput,
    ): void {
        $process = proc_open(
            array_merge([PHP_BINARY, self::SCRIPT], $arguments),
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);

        fwrite($pipes[0], $report);
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame($expectedExit, proc_close($process));
        self::assertStringContainsString($expectedOutput, (string) $output . (string) $error);
    }
}
