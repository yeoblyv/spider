<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Markdown\MarkdownLimitException;
use Spider\Markdown\MarkdownParser;
use Tests\Fixtures\Markdown\PathologicalMarkdown;

/**
 * Bounds the cost of parsing untrusted Markdown.
 *
 * Every case in {@see PathologicalMarkdown}, built to the default maximum
 * input size, must parse within an absolute time budget, and quadrupling
 * its size must multiply the time by less than 8: a linear path gives about
 * 4, a quadratic one about 16. Comparing a quarter of the size rather than a
 * half leaves room for the timing noise of shared CI runners, which can
 * exceed 1.5x between two runs. A ratio at or above the limit is measured
 * again, up to three times in all, and the best attempt counts: one slow
 * run on a busy runner passes on the next attempt, while a quadratic path
 * fails every time. Budgets are generous for the same reason, and because a
 * loaded coverage driver (pcov, Xdebug) slows parsing several times over;
 * the ratio check is what catches a regression. A separate
 * process confirms the whole corpus fits memory_limit=128M, since running
 * out of memory is a fatal error that cannot be caught in-process.
 *
 * The two emphasis tests at the end guard an earlier fix: the emphasis
 * delimiter stack once rescanned itself for every closer and was rebuilt on
 * every match, which made input full of unpaired or tiny emphasis runs
 * quadratic.
 */
final class MarkdownDenialOfServiceTest extends TestCase
{
    private const TIME_BUDGET_SECONDS = 2.0;
    private const TIME_BUDGET_WITH_COVERAGE_DRIVER_SECONDS = 10.0;
    private const MAX_QUADRUPLING_RATIO = 8.0;
    private const MAX_ATTEMPTS = 3;

    /**
     * Quarter-size timings below this are treated as this value, since
     * shorter runs are dominated by noise. A regression still shows: a
     * quadratic path that takes 0.05 s at a quarter of the size takes 0.8 s
     * at full size.
     */
    private const RATIO_FLOOR_SECONDS = 0.05;

    /** @return iterable<string, array{string, bool}> */
    public static function corpus(): iterable
    {
        foreach (PathologicalMarkdown::names() as $name) {
            yield $name => [$name, false];
            yield $name . ', wrapped' => [$name, true];
        }
    }

    #[DataProvider('corpus')]
    public function test_parsing_time_stays_bounded_and_linear(string $name, bool $multiline): void
    {
        $full = MarkdownParser::DEFAULT_MAX_INPUT_BYTES;
        $parser = new MarkdownParser();

        $quarterInput = PathologicalMarkdown::build($name, intdiv($full, 4), $multiline);
        $fullInput = PathologicalMarkdown::build($name, $full, $multiline);

        $ratio = INF;
        $fullSeconds = INF;
        $quarterSeconds = 0.0;
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS && $ratio >= self::MAX_QUADRUPLING_RATIO; $attempt++) {
            $quarter = $this->timeParse($parser, $quarterInput);
            $whole = $this->timeParse($parser, $fullInput);
            $fullSeconds = min($fullSeconds, $whole);
            $attemptRatio = $whole / max($quarter, self::RATIO_FLOOR_SECONDS);
            if ($attemptRatio < $ratio) {
                $ratio = $attemptRatio;
                $quarterSeconds = $quarter;
            }
        }

        $budget = extension_loaded('pcov') || extension_loaded('xdebug')
            ? self::TIME_BUDGET_WITH_COVERAGE_DRIVER_SECONDS
            : self::TIME_BUDGET_SECONDS;
        self::assertLessThan(
            $budget,
            $fullSeconds,
            sprintf('"%s" took %.2fs at %d bytes.', $name, $fullSeconds, $full),
        );
        self::assertLessThan(
            self::MAX_QUADRUPLING_RATIO,
            $ratio,
            sprintf(
                '"%s" grew %.1fx from a quarter of the size to full size (best of %d attempts, %.3fs at a quarter): worse than linear.',
                $name,
                $ratio,
                self::MAX_ATTEMPTS,
                $quarterSeconds,
            ),
        );
    }

    public function test_the_whole_corpus_fits_a_128_megabyte_memory_limit(): void
    {
        $script = <<<'PHP'
            require $argv[1];
            $parser = new Spider\Markdown\MarkdownParser();
            foreach (Tests\Fixtures\Markdown\PathologicalMarkdown::names() as $name) {
                foreach ([false, true] as $multiline) {
                    $parser->parse(Tests\Fixtures\Markdown\PathologicalMarkdown::build(
                        $name,
                        Spider\Markdown\MarkdownParser::DEFAULT_MAX_INPUT_BYTES,
                        $multiline,
                    ));
                }
            }
            echo 'peak=', memory_get_peak_usage(true);
            PHP;

        $process = proc_open(
            [PHP_BINARY, '-d', 'memory_limit=128M', '-r', $script, dirname(__DIR__, 2) . '/vendor/autoload.php'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        self::assertSame(0, $exitCode, "The corpus did not fit memory_limit=128M:\n{$stdout}\n{$stderr}");
        self::assertStringStartsWith('peak=', $stdout);
    }

    public function test_input_above_the_size_limit_is_rejected_before_parsing(): void
    {
        $parser = new MarkdownParser();
        $limit = MarkdownParser::DEFAULT_MAX_INPUT_BYTES;

        self::assertNotSame('', $parser->parse(str_repeat('a', $limit)));

        $this->expectException(MarkdownLimitException::class);
        $parser->parse(str_repeat('a', $limit + 1));
    }

    public function test_alternating_non_pairing_delimiters_do_not_degrade_quadratically(): void
    {
        // Delimiters of two different characters, so none of them ever pair —
        // the worst case for a stack that rescans from scratch per closer.
        $markdown = str_repeat('*_', 60_000);

        $start = microtime(true);
        (new MarkdownParser())->parse($markdown);
        $elapsed = microtime(true) - $start;

        self::assertLessThan(
            5.0,
            $elapsed,
            'Parsing degraded — likely a reintroduced quadratic pass over the emphasis delimiter stack.'
        );
    }

    public function test_many_small_emphasis_pairs_do_not_degrade_quadratically(): void
    {
        // Each "*a*" opens and closes immediately — the worst case for a
        // stack whose per-match cleanup cost scales with what remains of it.
        $markdown = str_repeat('*a* ', 20_000);

        $start = microtime(true);
        (new MarkdownParser())->parse($markdown);
        $elapsed = microtime(true) - $start;

        self::assertLessThan(
            5.0,
            $elapsed,
            'Parsing degraded — likely a reintroduced O(remaining stack size) cost per emphasis match.'
        );
    }

    private function timeParse(MarkdownParser $parser, string $markdown): float
    {
        $start = hrtime(true);
        $parser->parse($markdown);

        return (hrtime(true) - $start) / 1e9;
    }
}
