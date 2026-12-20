<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

/**
 * One traced operation. Mutable during its own lifetime (attributes, end time) but never shared across requests.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class Span
{
    private ?\DateTimeImmutable $endedAt = null;
    /** @var array<string, string|int|float|bool> */
    private array $attributes = [];

    public function __construct(
        public readonly string $traceId,
        public readonly string $spanId,
        public readonly ?string $parentSpanId,
        public readonly string $name,
        public readonly \DateTimeImmutable $startedAt,
    ) {
    }

    public function setAttribute(string $key, string|int|float|bool $value): void
    {
        $this->attributes[$key] = $value;
    }

    /** @return array<string, string|int|float|bool> */
    public function attributes(): array
    {
        return $this->attributes;
    }

    public function end(\DateTimeImmutable $when): void
    {
        $this->endedAt = $when;
    }

    public function endedAt(): ?\DateTimeImmutable
    {
        return $this->endedAt;
    }

    public function durationSeconds(): ?float
    {
        if ($this->endedAt === null) {
            return null;
        }

        return (float)$this->endedAt->format('U.u') - (float)$this->startedAt->format('U.u');
    }
}
