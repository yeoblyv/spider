<?php

declare(strict_types=1);

namespace Spider\Database;

/** Closed set of SQL join types {@see Query::join()} accepts. */
enum JoinType: string
{
    case Inner = 'INNER';
    case Left = 'LEFT';
    case Right = 'RIGHT';
}
