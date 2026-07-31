<?php

declare(strict_types=1);

namespace Tests\Contract;

use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Spider\Log\FileLogger;

/** Verifies FileLogger conforms to PSR-3, independent of its file-writing behavior. */
final class FileLoggerPsr3Test extends TestCase
{
    public function test_file_logger_implements_the_psr3_interface(): void
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-psr3-' . bin2hex(random_bytes(8));

        self::assertInstanceOf(LoggerInterface::class, new FileLogger($dir));

        @rmdir($dir);
    }
}
