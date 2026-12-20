<?php

declare(strict_types=1);

namespace Tests\Integration\Filesystem;

use PHPUnit\Framework\TestCase;
use Spider\Filesystem\Http\StreamHttpClient;
use Spider\Filesystem\S3\S3Filesystem;
use Spider\Filesystem\S3\SigV4Signer;
use Spider\Filesystem\WriteOptions;
use Tests\Fixtures\Clock\FixedClock;

/**
 * Uploads through S3Filesystem and the real stream HTTP client to a PHP
 * built-in server that records what it received, to check what PHP's http
 * stream wrapper actually puts on the wire.
 */
final class S3UploadOverHttpTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static int $port = 0;
    private static string $directory = '';

    public static function setUpBeforeClass(): void
    {
        self::$directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-echo-' . bin2hex(random_bytes(6));
        mkdir(self::$directory);
        file_put_contents(self::$directory . DIRECTORY_SEPARATOR . 'echo.php', <<<'PHP'
            <?php
            file_put_contents(__DIR__ . '/received.json', json_encode([
                'method' => $_SERVER['REQUEST_METHOD'],
                'content_type' => $_SERVER['CONTENT_TYPE'] ?? null,
                'content_length' => $_SERVER['CONTENT_LENGTH'] ?? null,
                'cache_control' => $_SERVER['HTTP_CACHE_CONTROL'] ?? null,
                'body' => file_get_contents('php://input'),
            ]));
            http_response_code(200);
            PHP);

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertNotFalse($socket);
        self::$port = (int)substr((string)strrchr((string)stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, self::$directory . DIRECTORY_SEPARATOR . 'echo.php'],
            [0 => ['pipe', 'r'], 1 => ['file', self::$directory . DIRECTORY_SEPARATOR . 'server.log', 'a'], 2 => ['file', self::$directory . DIRECTORY_SEPARATOR . 'server.log', 'a']],
            $pipes,
            self::$directory,
        );
        self::assertIsResource($process);
        self::$server = $process;

        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $probe = @fsockopen('127.0.0.1', self::$port, $errorCode, $errorMessage, 0.2);
            if ($probe !== false) {
                fclose($probe);

                return;
            }
            usleep(50_000);
        }
        self::fail('The echo server did not start.');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
        foreach (glob(self::$directory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir(self::$directory);
    }

    public function test_a_typed_upload_sends_its_content_type_and_length_without_a_notice(): void
    {
        $received = $this->upload('photo.png', 'bytes', new WriteOptions('image/png', 'max-age=60'));

        self::assertSame('PUT', $received['method']);
        self::assertSame('image/png', $received['content_type']);
        self::assertSame('5', $received['content_length']);
        self::assertSame('max-age=60', $received['cache_control']);
        self::assertSame('bytes', $received['body']);
    }

    public function test_an_untyped_upload_is_sent_as_octet_stream(): void
    {
        $received = $this->upload('blob', 'bytes');

        self::assertSame('application/octet-stream', $received['content_type']);
        self::assertSame('5', $received['content_length']);
    }

    public function test_an_empty_upload_sends_a_zero_content_length(): void
    {
        $received = $this->upload('empty.txt', '');

        self::assertSame('0', $received['content_length']);
        self::assertSame('', $received['body']);
    }

    /** @return array{method: string, content_type: ?string, content_length: ?string, cache_control: ?string, body: string} */
    private function upload(string $path, string $contents, ?WriteOptions $options = null): array
    {
        $record = self::$directory . DIRECTORY_SEPARATOR . 'received.json';
        @unlink($record);
        $filesystem = new S3Filesystem(
            new StreamHttpClient(),
            new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1'),
            new FixedClock(),
            'http://127.0.0.1:' . self::$port,
            'bucket',
        );

        $notices = [];
        set_error_handler(static function (int $severity, string $message) use (&$notices): bool {
            $notices[] = $message;

            return true;
        });
        try {
            $filesystem->write($path, $contents, $options);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $notices, 'The http stream wrapper must not add or complain about headers.');
        /** @var array{method: string, content_type: ?string, content_length: ?string, cache_control: ?string, body: string} $received */
        $received = json_decode((string)file_get_contents($record), true, 512, JSON_THROW_ON_ERROR);

        return $received;
    }
}
