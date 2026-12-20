<?php

declare(strict_types=1);

namespace Spider\Observability\Metrics;

/**
 * Renders a MetricsInterface snapshot as the Prometheus text exposition format, for a scrape endpoint an application wires up.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class PrometheusExporter
{
    public function export(MetricsInterface $metrics): string
    {
        $lines = [];
        $typeEmitted = [];

        foreach ($metrics->samples() as $sample) {
            if (!isset($typeEmitted[$sample->name])) {
                $lines[] = "# TYPE {$sample->name} {$this->typeName($sample->type)}";
                $typeEmitted[$sample->name] = true;
            }

            $lines[] = $sample->name . $this->labelSuffix($sample->labels) . ' ' . $this->formatValue($sample->value);
        }

        return $lines === [] ? '' : implode("\n", $lines) . "\n";
    }

    private function typeName(MetricType $type): string
    {
        return match ($type) {
            MetricType::Counter => 'counter',
            MetricType::Gauge => 'gauge',
            MetricType::Histogram => 'histogram',
        };
    }

    /** @param array<string, string> $labels */
    private function labelSuffix(array $labels): string
    {
        if ($labels === []) {
            return '';
        }

        $parts = [];
        foreach ($labels as $key => $value) {
            $parts[] = $key . '="' . addcslashes($value, "\"\\\n") . '"';
        }

        return '{' . implode(',', $parts) . '}';
    }

    private function formatValue(float $value): string
    {
        $formatted = rtrim(rtrim(sprintf('%.6f', $value), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
