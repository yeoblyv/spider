<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
use Spider\Http\ResponseEmitter;

final class ResponseEmitterTest extends TestCase
{
    public function test_it_outputs_the_body(): void
    {
        self::assertSame('hello', $this->emitted($this->response(), true));
    }

    public function test_it_outputs_the_body_from_the_start_of_a_read_stream(): void
    {
        $response = $this->response();
        $response->getBody()->getContents();

        self::assertSame('hello', $this->emitted($response, true));
    }

    public function test_it_outputs_nothing_without_the_body(): void
    {
        self::assertSame('', $this->emitted($this->response(), false));
    }

    private function response(): ResponseInterface
    {
        return (new Response(200, Stream::fromString('hello')))->withHeader('Content-Type', 'text/plain');
    }

    private function emitted(ResponseInterface $response, bool $withBody): string
    {
        $level = ob_get_level();
        ob_start();
        try {
            (new ResponseEmitter())->emit($response, $withBody);

            return (string)ob_get_clean();
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }
}
