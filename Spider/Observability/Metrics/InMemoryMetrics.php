<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

/**
 * Process-scoped implementation of {@see MetricsInterface}. observe()
 * simplifies "histogram" to a sum + count per name/label combination
 * (rendered as `_sum`/`_count` samples) rather than fixed buckets — enough
 * to compute an average, not a distribution; a real histogram needs bucket
 * boundaries a specific deployment would choose, which this generic
 * implementation has no basis for guessing.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class InMemoryMetrics implements MetricsInterface
{
    /** @var array<string, MetricSample> */
    private array $counters = [];
    /** @var array<string, MetricSample> */
    private array $gauges = [];
    /** @var array<string, array{name: string, count: int, sum: float, labels: array<string, string>}> */
    private array $histograms = [];

    public function increment(string $name, float $by = 1.0, array $labels = []): void
    {
        $key = $this->key($name, $labels);
        $current = isset($this->counters[$key]) ? $this->counters[$key]->value : 0.0;
        $this->counters[$key] = new MetricSample($name, MetricType::Counter, $current + $by, $labels);
    }

    public function gauge(string $name, float $value, array $labels = []): void
    {
        $this->gauges[$this->key($name, $labels)] = new MetricSample($name, MetricType::Gauge, $value, $labels);
    }

    public function observe(string $name, float $value, array $labels = []): void
    {
        $key = $this->key($name, $labels);
        $entry = $this->histograms[$key] ?? ['name' => $name, 'count' => 0, 'sum' => 0.0, 'labels' => $labels];
        $entry['count']++;
        $entry['sum'] += $value;
        $this->histograms[$key] = $entry;
    }

    public function samples(): array
    {
        $samples = [...array_values($this->counters), ...array_values($this->gauges)];

        foreach ($this->histograms as $entry) {
            $samples[] = new MetricSample($entry['name'] . '_sum', MetricType::Gauge, $entry['sum'], $entry['labels']);
            $samples[] = new MetricSample($entry['name'] . '_count', MetricType::Counter, (float)$entry['count'], $entry['labels']);
        }

        return $samples;
    }

    /** @param array<string, string> $labels */
    private function key(string $name, array $labels): string
    {
        ksort($labels);

        return $name . '|' . json_encode($labels, JSON_THROW_ON_ERROR);
    }
}
