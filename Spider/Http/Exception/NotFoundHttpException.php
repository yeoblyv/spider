<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class NotFoundHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '404 Not Found', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(404, $message, $headers, $code, $previous);
    }
}
