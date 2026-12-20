<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Http\Message\ResponseInterface;

/**
 * Emits a PSR-7 response to the PHP SAPI: status line, headers, then body.
 *
 * PSR-7 itself defines no such method — a response is a value object, not
 * something that knows how to output itself — so this is the one place
 * framework code calls header()/http_response_code()/echo.
 */
final class ResponseEmitter
{
    /**
     * Sends the status line and headers, then the body unless $withBody is false.
     *
     * @param bool $withBody Pass false when answering a HEAD request: the
     *                       response may still carry a body, such as an
     *                       error page rendered for it.
     *
     * @since 1.0.0
     */
    public function emit(ResponseInterface $response, bool $withBody = true): void
    {
        if (!headers_sent()) {
            http_response_code($response->getStatusCode());
            foreach ($response->getHeaders() as $name => $values) {
                foreach ($values as $value) {
                    header("{$name}: {$value}", false);
                }
            }
        }

        if (!$withBody) {
            return;
        }

        $body = $response->getBody();
        if ($body->isSeekable()) {
            $body->rewind();
        }

        while (!$body->eof()) {
            echo $body->read(8192);
        }
    }
}
