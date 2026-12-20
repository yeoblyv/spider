<?php

declare(strict_types=1);

namespace Spider\Http\Factory;

use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;
use Spider\Http\Message\Stream;

final class StreamFactory implements StreamFactoryInterface
{
    public function createStream(string $content = ''): StreamInterface
    {
        return Stream::fromString($content);
    }

    /**
     * @throws \RuntimeException         When $filename is empty or the file cannot be opened.
     * @throws \InvalidArgumentException When $mode is not an fopen() mode such as 'r', 'rb', 'w+' or 'x'.
     */
    public function createStreamFromFile(string $filename, string $mode = 'r'): StreamInterface
    {
        if ($filename === '') {
            throw new \RuntimeException('Filename must not be empty.');
        }
        if (preg_match('/^[rwaxc][bt]?\+?[bt]?$/D', $mode) !== 1) {
            throw new \InvalidArgumentException("Invalid file mode: \"{$mode}\"");
        }

        $resource = @fopen($filename, $mode);
        if ($resource === false) {
            throw new \RuntimeException("Unable to open file: \"{$filename}\"");
        }
        return new Stream($resource);
    }

    /** @param resource $resource */
    public function createStreamFromResource($resource): StreamInterface
    {
        return new Stream($resource);
    }
}
