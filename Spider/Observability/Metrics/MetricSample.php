<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

/**
 * One recorded value of a metric with its labels, as
 * {@see MetricsInterface::samples()} returns it.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final readonly class MetricSample
{
    /** @param array<string, string> $labels */
    public function __construct(
        public string $name,
        public MetricType $type,
        public float $value,
        public array $labels = [],
    ) {
    }
}
