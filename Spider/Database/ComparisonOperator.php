<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Closed set of SQL comparison operators that {@see Query::where()},
 * {@see Query::orWhere()} and {@see Query::join()} accept: an allow-list, so
 * an operator string can never carry arbitrary SQL.
 *
 * Every operator compares with exactly one value. IN, NOT IN and null checks
 * have their own methods: {@see Query::whereIn()}, {@see Query::whereNotIn()},
 * {@see Query::whereNull()} and {@see Query::whereNotNull()}. where() also
 * compiles a null value with "=" to IS NULL and with "!=" to IS NOT NULL.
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
