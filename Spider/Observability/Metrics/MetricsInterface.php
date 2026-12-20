<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

/**
 * Counters, gauges, and histograms (roadmap §6). {@see InMemoryMetrics} is
 * process-scoped — under PHP-FPM's shared-nothing model (ADR-0001) it only
 * reflects the current request, since nothing here persists between them.
 * A deployment needing real cross-request aggregation implements this
 * interface against a shared store (APCu on one host, Redis across many);
 * neither ships here, since neither extension is a guaranteed-available
 * dependency of this framework.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
interface MetricsInterface
{
    /** @param array<string, string> $labels */
    public function increment(string $name, float $by = 1.0, array $labels = []): void;

    /** @param array<string, string> $labels */
    public function gauge(string $name, float $value, array $labels = []): void;

    /** @param array<string, string> $labels */
    public function observe(string $name, float $value, array $labels = []): void;

    /** @return list<MetricSample> Every recorded sample, for an exporter to render. */
    public function samples(): array;
}
