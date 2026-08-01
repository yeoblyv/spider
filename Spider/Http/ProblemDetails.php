<?php

declare(strict_types=1);

namespace Spider\Http;

use Psr\Http\Message\ResponseInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;

/**
 * An RFC 7807 `application/problem+json` error body (docs/security-and-api-spec.md §I.6).
 * The API pipeline's error boundary is the only place these are built —
 * application code raises exceptions, {@see \Spider\Http\Middleware\Api\ApiErrorMiddleware}
 * turns them into one of these.
 */
final readonly class ProblemDetails
{
    /** @param array<string, mixed> $extensions Additional problem-specific members (e.g. "errors" for a validation failure). */
    public function __construct(
        public int $status,
        public string $title,
        public ?string $detail = null,
        public ?string $type = null,
        public ?string $instance = null,
        public array $extensions = [],
    ) {
    }

    public function toResponse(): ResponseInterface
    {
        $body = [
            'type' => $this->type ?? 'about:blank',
            'title' => $this->title,
            'status' => $this->status,
        ];
        if ($this->detail !== null) {
            $body['detail'] = $this->detail;
        }
        if ($this->instance !== null) {
            $body['instance'] = $this->instance;
        }
        $body += $this->extensions;

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

        return (new Response($this->status))
            ->withHeader('Content-Type', 'application/problem+json')
            ->withHeader('Cache-Control', 'no-store')
            ->withBody(Stream::fromString($json));
    }
}
