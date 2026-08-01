<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

enum MetricType
{
    case Counter;
    case Gauge;
    case Histogram;
}
