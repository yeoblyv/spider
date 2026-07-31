<?php

declare(strict_types=1);

namespace Spider\Database;

/** A single page of results from {@see Query::paginate()}, plus enough to render pagination controls. */
final class Paginator
{
    /**
     * @param array<int, array<string, mixed>> $items The current page's rows.
     * @param int $total Total rows matching the query, across every page.
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $perPage,
        public readonly int $currentPage,
    ) {
    }

    public function lastPage(): int
    {
        if ($this->perPage < 1 || $this->total < 1) {
            return 1;
        }
        return (int)ceil($this->total / $this->perPage);
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage();
    }
}
