<?php

declare(strict_types=1);

namespace Tests\Unit\Database;

use PHPUnit\Framework\TestCase;
use Spider\Database\Identifier;

final class IdentifierTest extends TestCase
{
    public function test_it_quotes_a_bare_identifier(): void
    {
        self::assertSame('`users`', Identifier::quote('users'));
    }

    public function test_it_quotes_a_table_qualified_identifier(): void
    {
        self::assertSame('`users`.`id`', Identifier::quote('users.id'));
    }

    /** @dataProvider maliciousIdentifiers */
    public function test_it_rejects_an_identifier_that_is_not_a_plain_name(string $identifier): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Identifier::quote($identifier);
    }

    /** @return iterable<string, array{0: string}> */
    public static function maliciousIdentifiers(): iterable
    {
        yield 'trailing statement' => ['users; DROP TABLE users; --'];
        yield 'embedded backtick' => ['users`; DROP TABLE users; --'];
        yield 'embedded space' => ['users id'];
        yield 'empty string' => [''];
        yield 'leading digit' => ['1users'];
        yield 'sql comment' => ['users -- '];
        yield 'parentheses' => ['COUNT(*)'];
        yield 'trailing newline' => ["users\n"];
        yield 'trailing newline after qualified name' => ["users.id\n"];
    }
}
