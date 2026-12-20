<?php

declare(strict_types=1);

namespace Spider\Http;

/**
 * HTTP methods as bit flags for route definitions; combine them with `|`.
 *
 * A route that allows GET also serves HEAD: the router falls back to it and
 * the response keeps the GET status and headers without the body. A plain
 * OPTIONS request on a routed path is answered with 204 and an Allow header.
 * Register HEAD or OPTIONS only for a route that handles them itself.
 */
final class HttpMethod
{
    public const GET     = 1 << 0;
    public const POST    = 1 << 1;
    public const PUT     = 1 << 2;
    public const DELETE  = 1 << 3;
    public const PATCH   = 1 << 4;

    /**
     * For a route that handles HEAD itself. Routes that allow GET serve HEAD
     * without it.
     *
     * @since 1.0.0
     */
    public const HEAD    = 1 << 5;

    /**
     * For a route that handles OPTIONS itself. Without one, a routed path
     * answers OPTIONS with 204 and an Allow header.
     *
     * @since 1.0.0
     */
    public const OPTIONS = 1 << 6;

    /**
     * Every method except HEAD and OPTIONS, which are answered without their
     * flags. Route caches store this bitmask, so its value is fixed.
     */
    public const ANY     = self::GET
        | self::POST
        | self::PUT
        | self::DELETE
        | self::PATCH;

    private const FLAGS = [
        'GET' => self::GET,
        'POST' => self::POST,
        'PUT' => self::PUT,
        'DELETE' => self::DELETE,
        'PATCH' => self::PATCH,
        'HEAD' => self::HEAD,
        'OPTIONS' => self::OPTIONS,
    ];

    /**
     * The flag for an upper-case method name, or 0 for a method without one.
     *
     * @since 1.0.0
     */
    public static function fromName(string $method): int
    {
        return self::FLAGS[$method] ?? 0;
    }

    /**
     * The names of the methods whose flags are set, in the order the flags
     * are declared.
     *
     * @return list<string>
     *
     * @since 1.0.0
     */
    public static function names(int $methods): array
    {
        $names = [];
        foreach (self::FLAGS as $name => $flag) {
            if (($methods & $flag) !== 0) {
                $names[] = $name;
            }
        }

        return $names;
    }
}
