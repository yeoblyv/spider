<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class PayloadTooLargeHttpException extends HttpException
{
    /** @param array<string,string> $headers */
    public function __construct(string $message = '413 Payload Too Large', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(413, $message, $headers, $code, $previous);
    }
}
