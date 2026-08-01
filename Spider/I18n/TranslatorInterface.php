<?php

declare(strict_types=1);

namespace Spider\I18n;

interface TranslatorInterface
{
    /**
     * Looks up $key (e.g. "validation.required", or "welcome" for the
     * default "messages" group) and substitutes `:name`-style placeholders
     * from $replace. Falls back to the configured fallback locale, then to
     * $key itself, if no translation is found — an untranslated string
     * stays visibly a key rather than silently disappearing.
     *
     * @param array<string, string> $replace
     */
    public function trans(string $key, array $replace = [], ?string $locale = null): string;

    /**
     * Like {@see trans()}, but $key's message is a `|`-separated set of
     * `category:text` segments — each segment must start with a recognized
     * CLDR category name (zero/one/two/few/many/other) plus ":", e.g.
     * "one::count item|other::count items" (the text itself starts with a
     * ":count" placeholder, hence the double colon) — and the category
     * matching $count (per {@see PluralRules}) is used, falling back to
     * "other" for a category the message didn't define. A message with no
     * recognized category prefix is treated as plain text, same as trans().
     * ":count" in $replace is set automatically from $count.
     *
     * @param array<string, string> $replace
     */
    public function choice(string $key, int $count, array $replace = [], ?string $locale = null): string;
}
