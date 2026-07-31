<?php

declare(strict_types=1);

namespace Spider\Http\Exception;

class HttpException extends \RuntimeException
{
    protected int $status;
    /** @var array<string,string> */
    protected array $headers;

    /** @param array<string,string> $headers */
    public function __construct(int $status, string $message = '', array $headers = [], int $code = 0, ?\Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
        $this->status  = $status;
        $this->headers = $headers;
    }

    public function getStatusCode(): int
    {
        return $this->status;
    }
    /** @return array<string,string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }
}
