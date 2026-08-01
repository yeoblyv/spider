<?php

declare(strict_types=1);

namespace Spider\I18n;

/**
 * CLDR plural-category selection (roadmap §5's "MUST provide ... pluralization"),
 * hand-rolled rather than pulled from a full CLDR data package (the same
 * "build the primitive, not the SDK" call made for Stage 6's tracing and
 * Stage 7's mailer/filesystem clients): only the locale families actually
 * verified against CLDR's plural rules are implemented below. Add a family
 * here (with its CLDR rule cited) before relying on a new locale's
 * pluralization being correct — an unlisted locale silently gets the
 * two-category default, which is right for most but not all languages
 * (e.g. Arabic's six categories are not covered).
 */
final class PluralRules
{
    /**
     * en (and this default): CLDR "one": n = 1; "other": everything else.
     * ru, uk: CLDR "one"/"few"/"many"/"other" — both share the exact same
     * integer thresholds (verified against CLDR's plural rules data).
     */
    public function category(string $locale, int $count): string
    {
        return match ($this->family($locale)) {
            'ru' => $this->russianFamily($count),
            default => $this->defaultFamily($count),
        };
    }

    private function family(string $locale): string
    {
        $base = strtolower(explode('_', str_replace('-', '_', $locale))[0]);

        return in_array($base, ['ru', 'uk'], true) ? 'ru' : 'default';
    }

    private function defaultFamily(int $count): string
    {
        return $count === 1 ? 'one' : 'other';
    }

    private function russianFamily(int $count): string
    {
        $n = abs($count);
        $mod10 = $n % 10;
        $mod100 = $n % 100;

        if ($mod10 === 1 && $mod100 !== 11) {
            return 'one';
        }
        if ($mod10 >= 2 && $mod10 <= 4 && !($mod100 >= 12 && $mod100 <= 14)) {
            return 'few';
        }
        if ($mod10 === 0 || $mod10 >= 5 || ($mod100 >= 11 && $mod100 <= 14)) {
            return 'many';
        }

        return 'other';
    }
}
