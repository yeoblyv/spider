<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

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
