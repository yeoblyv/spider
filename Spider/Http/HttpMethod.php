<?php

declare(strict_types=1);

namespace Spider\Http;

/** HTTP methods supported by the routing API.
 *
 * @since 1.0.0
 */
enum HttpMethod: string
{
    case GET = 'GET';
    case HEAD = 'HEAD';
    case POST = 'POST';
    case PUT = 'PUT';
    case PATCH = 'PATCH';
    case DELETE = 'DELETE';
    case OPTIONS = 'OPTIONS';

    /**
     * Return a supported method from a request, or null for an unknown method.
     *
     * @since 1.0.0
     */
    public static function fromRequestMethod(string $method): ?self
    {
        return self::tryFrom(strtoupper($method));
    }
}
