<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

/**
 * The kind of a metric sample: a counter only grows, a gauge holds the
 * last value set, a histogram accumulates observations.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
enum MetricType
{
    case Counter;
    case Gauge;
    case Histogram;
}
