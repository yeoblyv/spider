<?php

declare(strict_types=1);

namespace Tests\Functional\Support;

/**
 * Runs the application under PHP's built-in web server for functional tests
 * and speaks raw HTTP/1.0 to it, so request lines reach the server exactly as
 * written (HTTP clients normalize paths such as '//x').
 */
final class BuiltInServer
{
    /** @var resource|null */
    private $process;
    private string $logFile;
    private int $port = 0;

    /** @param array<string, string> $env Environment overrides for the server process. */
    public function __construct(private readonly string $root, private readonly array $env = [])
    {
        $this->logFile = (string) tempnam(sys_get_temp_dir(), 'spider-php-s-');
    }

    public function start(): void
    {
        $lastError = '';
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->port = self::freePort();
            $env = array_merge(getenv(), [
                'APP_ENV' => 'prod',
                'APP_DEBUG' => 'false',
                // An obviously fake key, built at runtime so no key literal is committed.
                'APP_KEY' => base64_encode(str_repeat('k', 32)),
                'LOG_LEVEL' => 'warning',
                'DB_HOST' => '127.0.0.1',
                'DB_PORT' => (string) self::freePort(),
                'DB_PASS' => '',
            ], $this->env);
            $command = [PHP_BINARY, '-S', '127.0.0.1:' . $this->port, '-t', 'Public', 'Public/index.php'];
            $descriptors = [0 => ['pipe', 'r'], 1 => ['file', $this->logFile, 'a'], 2 => ['file', $this->logFile, 'a']];
            $process = proc_open($command, $descriptors, $pipes, $this->root, $env);
            if (!is_resource($process)) {
                throw new \RuntimeException('Could not start the built-in server.');
            }
            fclose($pipes[0]);
            $this->process = $process;

            if ($this->waitUntilListening(10.0)) {
                return;
            }
            $lastError = (string) file_get_contents($this->logFile);
            $this->stop();
        }

        throw new \RuntimeException('The built-in server did not start: ' . $lastError);
    }

    public function stop(): void
    {
        if (is_resource($this->process)) {
            proc_terminate($this->process);
            proc_close($this->process);
        }
        $this->process = null;
    }

    public function __destruct()
    {
        $this->stop();
        @unlink($this->logFile);
    }

    public function port(): int
    {
        return $this->port;
    }

    /**
     * Send one request line with headers and return the parsed response.
     *
     * @param array<string, string> $headers
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    public function rawRequest(string $requestLine, array $headers = [], string $body = ''): array
    {
        $socket = @stream_socket_client('tcp://127.0.0.1:' . $this->port, $errno, $errstr, 5.0);
        if ($socket === false) {
            throw new \RuntimeException("Could not connect to the built-in server: {$errstr}");
        }
        stream_set_timeout($socket, 10);

        $headers += ['Host' => '127.0.0.1:' . $this->port, 'Connection' => 'close'];
        $message = $requestLine . "\r\n";
        foreach ($headers as $name => $value) {
            $message .= $name . ': ' . $value . "\r\n";
        }
        if ($body !== '') {
            $message .= 'Content-Length: ' . strlen($body) . "\r\n";
        }
        fwrite($socket, $message . "\r\n" . $body);

        $raw = (string) stream_get_contents($socket);
        fclose($socket);

        [$head, $responseBody] = array_pad(explode("\r\n\r\n", $raw, 2), 2, '');
        $lines = explode("\r\n", $head);
        $status = preg_match('#^HTTP/\d\.\d (\d{3})#', (string) array_shift($lines), $m) === 1 ? (int) $m[1] : 0;
        $parsed = [];
        foreach ($lines as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $parsed[strtolower(trim($name))] = trim($value);
            }
        }

        return ['status' => $status, 'headers' => $parsed, 'body' => $responseBody];
    }

    private function waitUntilListening(float $seconds): bool
    {
        $deadline = microtime(true) + $seconds;
        while (microtime(true) < $deadline) {
            $socket = @stream_socket_client('tcp://127.0.0.1:' . $this->port, $errno, $errstr, 0.2);
            if ($socket !== false) {
                fclose($socket);

                return true;
            }
            usleep(100_000);
        }

        return false;
    }

    private static function freePort(): int
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            throw new \RuntimeException("No free port: {$errstr}");
        }
        $name = (string) stream_socket_get_name($server, false);
        fclose($server);

        return (int) substr($name, (int) strrpos($name, ':') + 1);
    }
}
