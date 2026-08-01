<?php

declare(strict_types=1);

namespace Tests\Fixtures\I18n;

use Spider\I18n\MessageLoaderInterface;

/** An in-memory stand-in for {@see \Spider\I18n\FileMessageLoader}, per docs/testing.md §4. */
final class ArrayMessageLoader implements MessageLoaderInterface
{
    /** @param array<string, array<string, array<string, mixed>>> $messages locale => group => tree */
    public function __construct(private readonly array $messages)
    {
    }

    public function load(string $locale, string $group): array
    {
        return $this->messages[$locale][$group] ?? [];
    }
}
