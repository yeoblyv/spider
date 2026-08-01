<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class UnauthorizedHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '401 Unauthorized', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(401, $message, $headers, $code, $previous);
    }
}
