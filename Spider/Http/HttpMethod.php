<?php

declare(strict_types=1);

namespace Spider\Http;

final class HttpMethod
{
    public const GET     = 1 << 0;
    public const POST    = 1 << 1;
    public const PUT     = 1 << 2;
    public const DELETE  = 1 << 3;
    public const PATCH   = 1 << 4;
    public const ANY     = self::GET
        | self::POST
        | self::PUT
        | self::DELETE
        | self::PATCH;
}
