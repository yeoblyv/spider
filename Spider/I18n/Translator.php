<?php

declare(strict_types=1);

namespace Spider\I18n;

final class Translator implements TranslatorInterface
{
    /** Recognized CLDR category names — a `|`-segment must start with one of these plus ":" to count as a plural variant, not just contain a colon somewhere (a plain message can itself contain ":count" placeholder text). */
    private const CATEGORIES = 'zero|one|two|few|many|other';

    public function __construct(
        private readonly MessageLoaderInterface $loader,
        private readonly PluralRules $pluralRules,
        private readonly Locale $locale,
    ) {
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $message = $this->resolve($key, $locale ?? $this->locale->code);
        if ($message === null) {
            return $key;
        }

        return $this->applyReplacements($message, $replace);
    }

    public function choice(string $key, int $count, array $replace = [], ?string $locale = null): string
    {
        $resolvedLocale = $locale ?? $this->locale->code;
        $message = $this->resolve($key, $resolvedLocale);
        if ($message === null) {
            return $key;
        }

        $segment = $this->selectPluralSegment($message, $count, $resolvedLocale);
        $replace['count'] = (string)$count;

        return $this->applyReplacements($segment, $replace);
    }

    private function resolve(string $key, string $locale): ?string
    {
        [$group, $path] = $this->splitKey($key);

        $value = $this->lookup($this->loader->load($locale, $group), $path);
        if ($value === null && $locale !== $this->locale->fallbackCode) {
            $value = $this->lookup($this->loader->load($this->locale->fallbackCode, $group), $path);
        }

        return $value;
    }

    /** @return array{0: string, 1: list<string>} */
    private function splitKey(string $key): array
    {
        if (!str_contains($key, '.')) {
            return ['messages', [$key]];
        }

        $segments = explode('.', $key);
        $group = array_shift($segments);

        return [$group, $segments];
    }

    /**
     * @param array<string, mixed> $messages
     * @param list<string> $path
     */
    private function lookup(array $messages, array $path): ?string
    {
        $value = $messages;
        foreach ($path as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return null;
            }
            $value = $value[$segment];
        }

        return is_string($value) ? $value : null;
    }

    /** @param array<string, string> $replace */
    private function applyReplacements(string $message, array $replace): string
    {
        foreach ($replace as $search => $value) {
            $message = str_replace(':' . $search, $value, $message);
        }

        return $message;
    }

    private function selectPluralSegment(string $message, int $count, string $locale): string
    {
        $segments = [];
        foreach (explode('|', $message) as $segment) {
            if (preg_match('/^(' . self::CATEGORIES . '):(.*)$/s', $segment, $matches) === 1) {
                $segments[$matches[1]] = $matches[2];
            }
        }

        if ($segments === []) {
            return $message;
        }

        $category = $this->pluralRules->category($locale, $count);

        return $segments[$category] ?? $segments['other'] ?? reset($segments);
    }
}
