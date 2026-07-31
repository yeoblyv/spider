<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class ForbiddenHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '403 Forbidden', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(403, $message, $headers, $code, $previous);
    }
}
