<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class BadRequestHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '400 Bad Request', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(400, $message, $headers, $code, $previous);
    }
}
