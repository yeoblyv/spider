<?php

declare(strict_types=1);

namespace Spider\Console;

/** Parses argv (already without the script name and command name) into positional arguments and `--name`/`--name=value` options. */
final class Input
{
    /** @var list<string> */
    private array $arguments = [];
    /** @var array<string, string|bool> */
    private array $options = [];

    /** @param list<string> $argv */
    public function __construct(array $argv)
    {
        foreach ($argv as $token) {
            if (!str_starts_with($token, '--')) {
                $this->arguments[] = $token;
                continue;
            }

            $body = substr($token, 2);
            if (str_contains($body, '=')) {
                [$key, $value] = explode('=', $body, 2);
                $this->options[$key] = $value;
            } else {
                $this->options[$body] = true;
            }
        }
    }

    public function argument(int $index): ?string
    {
        return $this->arguments[$index] ?? null;
    }

    /** @return list<string> */
    public function arguments(): array
    {
        return $this->arguments;
    }

    public function option(string $name, string|bool|null $default = null): string|bool|null
    {
        return $this->options[$name] ?? $default;
    }

    public function hasOption(string $name): bool
    {
        return array_key_exists($name, $this->options);
    }
}
