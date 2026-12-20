<?php

declare(strict_types=1);

namespace Tests\Unit\Database\MySQL;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Database\MySQL\ErrorMessageRedactor;

final class ErrorMessageRedactorTest extends TestCase
{
    /** @return iterable<string, array{string, string, list<string>}> */
    public static function messages(): iterable
    {
        yield 'duplicate entry' => [
            "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'alice@example.com' for key 'users.email'",
            "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '?'",
            ['alice@example.com', 'users.email'],
        ];
        yield 'access denied' => [
            "SQLSTATE[HY000] [1045] Access denied for user 'app'@'10.0.0.5' (using password: YES)",
            "SQLSTATE[HY000] [1045] Access denied for user '?' (using password: YES)",
            ['app', '10.0.0.5'],
        ];
        yield 'quote inside the value' => [
            "Duplicate entry 'o'brien' and 'x' for key 'k'",
            "Duplicate entry '?'",
            ['brien', 'x'],
        ];
        yield 'escaped quotes' => [
            "Incorrect integer value: 'it\\'s' for column 'n' at row 1",
            "Incorrect integer value: '?' at row 1",
            ['it', 'column'],
        ];
        yield 'one unpaired quote' => [
            "Data truncated near 'secret-tail",
            "Data truncated near '?",
            ['secret-tail'],
        ];
        yield 'no quotes' => [
            'SQLSTATE[42S02]: Base table or view not found',
            'SQLSTATE[42S02]: Base table or view not found',
            [],
        ];
    }

    /** @param list<string> $leaks */
    #[DataProvider('messages')]
    public function test_values_are_removed_from_driver_messages(string $message, string $expected, array $leaks): void
    {
        $redacted = ErrorMessageRedactor::redact($message);

        self::assertSame($expected, $redacted);
        foreach ($leaks as $leak) {
            self::assertStringNotContainsString($leak, $redacted);
        }
    }
}
