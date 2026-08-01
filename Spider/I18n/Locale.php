<?php

declare(strict_types=1);

namespace Spider\I18n;

/** The active locale, its translation fallback, and the timezone user-facing dates/times display in (roadmap §5's "locale and timezone handling"). */
final readonly class Locale
{
    public function __construct(
        public string $code,
        public string $fallbackCode = 'en',
        public string $timezone = 'UTC',
    ) {
    }

    /** Converts a UTC instant (how Spider stores every timestamp — see e.g. DatabaseQueue's own docblock) to this locale's display timezone. */
    public function toDisplayTimezone(\DateTimeImmutable $utc): \DateTimeImmutable
    {
        return $utc->setTimezone(new \DateTimeZone($this->timezone));
    }
}
