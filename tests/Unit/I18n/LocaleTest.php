<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;
use Spider\I18n\Locale;

final class LocaleTest extends TestCase
{
    public function test_it_converts_a_utc_instant_to_its_display_timezone(): void
    {
        $locale = new Locale('uk', 'en', 'Europe/Kyiv');
        $utc = new \DateTimeImmutable('2026-01-01T10:00:00+00:00');

        $displayed = $locale->toDisplayTimezone($utc);

        self::assertSame('2026-01-01T12:00:00+02:00', $displayed->format('c'));
    }

    public function test_defaults_are_english_fallback_and_utc(): void
    {
        $locale = new Locale('en');

        self::assertSame('en', $locale->fallbackCode);
        self::assertSame('UTC', $locale->timezone);
    }
}
