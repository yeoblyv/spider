<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class MethodNotAllowedHttpException extends HttpException
{
    /** @param string[] $allowed */
    public function __construct(array $allowed, string $message = '405 Method Not Allowed', int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct(405, $message, ['Allow' => implode(', ', $allowed)], $code, $previous);
    }
}
