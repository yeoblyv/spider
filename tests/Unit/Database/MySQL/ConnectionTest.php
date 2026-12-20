<?php

declare(strict_types=1);

namespace Tests\Unit\Database\MySQL;

use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Spider\Database\MySQL\Connection;

final class ConnectionTest extends TestCase
{
    public function test_in_transaction_is_false_without_opening_a_connection(): void
    {
        $connection = new Connection('127.0.0.1', 'missing', 'root', '', 1, new NullLogger());

        self::assertFalse($connection->inTransaction());
    }
}
