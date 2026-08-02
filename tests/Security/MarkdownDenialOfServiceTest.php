<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Markdown\MarkdownParser;

/**
 * Regression coverage for an algorithmic-complexity bug found during an
 * independent security review ahead of the 1.0.0 release: the emphasis
 * delimiter-stack algorithm rescanned the whole stack per closer with no
 * bound (missing the spec's "openers_bottom" optimization), and separately
 * rebuilt the stack array on every match — together making input full of
 * delimiters that never pair, or many small pairs, quadratic in size. A
 * ~64 KB adversarial paragraph pinned a PHP worker for tens of seconds.
 * Fixed by giving the delimiter stack its own doubly-linked structure
 * (removal in O(1) regardless of remaining size) plus the spec's per-class
 * lower-bound tracking (a failed search is never repeated below the point
 * it already failed at).
 */
final class MarkdownDenialOfServiceTest extends TestCase
{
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
}
