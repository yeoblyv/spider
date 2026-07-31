<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Closed set of SQL comparison operators {@see Query::where()} accepts — an
 * allow-list so an operator string can never smuggle arbitrary SQL (closes
 * audit finding F-06).
 *
 * Limited to operators that take exactly one bound value; `IN`/`NOT IN`
 * (multiple values) and `IS [NOT] NULL` (no value) need a shape `where()`
 * does not support yet and are left for the query builder extension work in
 * docs/roadmap.md §2.
 */
enum ComparisonOperator: string
{
    case Equal = '=';
    case NotEqual = '!=';
    case LessThan = '<';
    case LessThanOrEqual = '<=';
    case GreaterThan = '>';
    case GreaterThanOrEqual = '>=';
    case Like = 'LIKE';
    case NotLike = 'NOT LIKE';
}
