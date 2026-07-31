<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\Paginator;

final class PaginatorTest extends TestCase
{
    public function test_last_page_for_an_exact_multiple(): void
    {
        $p = new Paginator(items: [], total: 20, perPage: 10, currentPage: 1);

        self::assertSame(2, $p->lastPage());
    }

    public function test_last_page_rounds_up_a_partial_final_page(): void
    {
        $p = new Paginator(items: [], total: 21, perPage: 10, currentPage: 1);

        self::assertSame(3, $p->lastPage());
    }

    public function test_last_page_is_one_when_there_are_no_results(): void
    {
        $p = new Paginator(items: [], total: 0, perPage: 10, currentPage: 1);

        self::assertSame(1, $p->lastPage());
        self::assertFalse($p->hasMorePages());
    }

    public function test_has_more_pages_is_false_on_the_last_page(): void
    {
        $p = new Paginator(items: [], total: 20, perPage: 10, currentPage: 2);

        self::assertFalse($p->hasMorePages());
    }

    public function test_has_more_pages_is_true_before_the_last_page(): void
    {
        $p = new Paginator(items: [], total: 20, perPage: 10, currentPage: 1);

        self::assertTrue($p->hasMorePages());
    }
}
