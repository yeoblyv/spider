<?php

declare(strict_types=1);

namespace Spider\Http\Middleware\Api;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\Exception\BadRequestHttpException;
use Spider\Http\Exception\PayloadTooLargeHttpException;

/**
 * Parses a `application/json` request body into the parsed body, with a
 * maximum size and nesting depth enforced before/during parsing
 * (docs/security-and-api-spec.md §I.1). A request whose body is some other
 * content type passes through untouched — this middleware only concerns
 * itself with JSON.
 */
final class JsonBodyMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly int $maxBodyBytes = 1_048_576,
        private readonly int $maxDepth = 32,
    ) {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!str_contains($request->getHeaderLine('Content-Type'), 'application/json')) {
            return $handler->handle($request);
        }

        $declaredLength = $request->getHeaderLine('Content-Length');
        if (ctype_digit($declaredLength) && (int)$declaredLength > $this->maxBodyBytes) {
            throw new PayloadTooLargeHttpException("Request body exceeds the {$this->maxBodyBytes}-byte limit.");
        }

        $body = (string)$request->getBody();
        if (strlen($body) > $this->maxBodyBytes) {
            throw new PayloadTooLargeHttpException("Request body exceeds the {$this->maxBodyBytes}-byte limit.");
        }

        if (trim($body) === '') {
            return $handler->handle($request->withParsedBody([]));
        }

        try {
            $decoded = json_decode($body, true, $this->maxDepth, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new BadRequestHttpException('Malformed JSON body: ' . $e->getMessage());
        }

        if (!is_array($decoded)) {
            throw new BadRequestHttpException('JSON request body must decode to an object or array.');
        }

        return $handler->handle($request->withParsedBody($decoded));
    }
}
