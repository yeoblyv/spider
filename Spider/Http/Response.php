<?php

declare(strict_types=1);

namespace Spider\Http;

class Response implements ResponseInterface
{
    /** @var array<string, string> */
    private array $headers = [];
    private int $status = 200;
    private string $body = '';
    private ?string $filePath = null;

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }
    public function getHeader(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }
    /** @return array<string, string> */
    public function getHeaders(): array
    {
        return $this->headers;
    }
    public function setStatus(int $code): self
    {
        $this->status = $code;
        return $this;
    }

    public function write(string $content): self
    {
        $this->filePath = null;
        $this->body .= $content;
        return $this;
    }

    /** @param array<string, mixed> $params */
    public function render(string $file, array $params = []): self
    {
        if (!is_readable($file)) {
            throw new \RuntimeException("Template not found: {$file}");
        }
        $this->filePath = null;
        extract($params, EXTR_SKIP);
        ob_start();
        include $file;
        $this->body .= (string)ob_get_clean();
        return $this;
    }

    public function redirect(string $location, int $status = 302): void
    {
        $this->filePath = null;
        $this->setStatus($status);
        $this->setHeader('Location', $location);
        $this->setHeader('Content-Type', 'text/plain; charset=utf-8');
        $this->write("Redirecting to {$location}");
    }

    /** Switch to streaming a file; set any headers before calling this. */
    public function sendFile(string $absolutePath): self
    {
        if (!is_file($absolutePath) || !is_readable($absolutePath)) {
            throw new \RuntimeException("File not readable: {$absolutePath}");
        }
        $this->body = '';
        $this->filePath = $absolutePath;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }
    public function isFileResponse(): bool
    {
        return $this->filePath !== null;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $n => $v) {
            header("{$n}: {$v}", true);
        }

        if ($this->filePath !== null) {
            if (!isset($this->headers['Content-Length'])) {
                header('Content-Length: ' . (string)filesize($this->filePath), true);
            }
            readfile($this->filePath);
            return;
        }
        echo $this->body;
    }
}
