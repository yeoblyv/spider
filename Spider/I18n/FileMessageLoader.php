<?php

declare(strict_types=1);

namespace Spider\I18n;

/**
 * Loads message trees from `{$baseDir}/{$locale}/{$group}.php` files, each
 * expected to `return` a (possibly nested) associative array — the same
 * "PHP file returning a value" convention as Spider's own config/route/
 * migration files.
 */
final class FileMessageLoader implements MessageLoaderInterface
{
    public function __construct(private readonly string $baseDir)
    {
    }

    public function load(string $locale, string $group): array
    {
        $file = "{$this->baseDir}/{$locale}/{$group}.php";
        if (!is_file($file)) {
            return [];
        }

        $messages = require $file;
        if (!is_array($messages)) {
            throw new \RuntimeException("A message file must return an array: \"{$file}\"");
        }

        return $messages;
    }
}
