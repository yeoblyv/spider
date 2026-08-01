<?php

declare(strict_types=1);

namespace Spider\I18n;

interface MessageLoaderInterface
{
    /**
     * The message tree for $locale's $group (e.g. "messages" for a
     * `messages.php` file), possibly nested for dot-path keys like
     * "validation.custom.email.required". Returns [] when nothing is
     * defined for this locale/group — a missing translation, not an error.
     *
     * @return array<string, mixed>
     */
    public function load(string $locale, string $group): array;
}
