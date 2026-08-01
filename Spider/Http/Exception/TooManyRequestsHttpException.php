<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class TooManyRequestsHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '429 Too Many Requests', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(429, $message, $headers, $code, $previous);
    }
}
