<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\TestCase;
use Spider\Database\Query;
use Tests\Fixtures\Database\TestDatabase;

/**
 * Regression suite for audit finding F-06: identifiers (table/column names)
 * were interpolated into SQL verbatim, with only bound values parameterized.
 * Fixed by routing every identifier through Identifier::quote()'s allow-list
 * and every where() operator through ComparisonOperator's closed set.
 */
final class QueryBuilderIdentifierInjectionTest extends TestCase
{
    public function test_a_malicious_order_by_column_is_rejected_rather_than_interpolated(): void
    {
        $db = TestDatabase::create();
        $db->query('CREATE TABLE users (id ' . TestDatabase::autoIncrementPrimaryKey($db) . ', name TEXT)');
        $db->query("INSERT INTO users (name) VALUES ('root')");

        $this->expectException(\InvalidArgumentException::class);

        (new Query($db))->table('users')->orderBy('id; DROP TABLE users; --')->get();
    }

    public function test_a_malicious_where_column_never_reaches_sql(): void
    {
        $db = TestDatabase::create();
        $db->query('CREATE TABLE users (id ' . TestDatabase::autoIncrementPrimaryKey($db) . ', name TEXT)');
        $db->query("INSERT INTO users (name) VALUES ('root')");

        $this->expectException(\InvalidArgumentException::class);

        (new Query($db))->table('users')->where('1=1 UNION SELECT sql FROM sqlite_master; --', '=', 1)->get();
    }
}
