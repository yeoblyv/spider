<?php

declare(strict_types=1);

namespace Spider\Http;

interface ResponseInterface
{
    public function setHeader(string $name, string $value): self;
    public function getHeader(string $name): ?string;

    /** @return array<string, string> */
    public function getHeaders(): array;
    public function setStatus(int $code): self;
    public function write(string $content): self;

    /** @param array<string, mixed> $params */
    public function render(string $file, array $params = []): self;
    public function redirect(string $location, int $status = 302): void;

    /** Switch to streaming a file; set any headers before calling this. */
    public function sendFile(string $absolutePath): self;

    public function getBody(): string;

    /** Emit status, headers and body to the client. */
    public function send(): void;

    /** True when the response streams a file rather than a body string. */
    public function isFileResponse(): bool;
}
