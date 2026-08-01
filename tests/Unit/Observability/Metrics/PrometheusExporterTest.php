<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Metrics;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Metrics\InMemoryMetrics;
use Spider\Observability\Metrics\PrometheusExporter;

final class PrometheusExporterTest extends TestCase
{
    public function test_a_counter_is_rendered_with_its_type_comment(): void
    {
        $metrics = new InMemoryMetrics();
        $metrics->increment('requests_total', 3.0);

        $text = (new PrometheusExporter())->export($metrics);

        self::assertStringContainsString("# TYPE requests_total counter\n", $text);
        self::assertStringContainsString("requests_total 3\n", $text);
    }

    public function test_labels_are_rendered_in_prometheus_syntax(): void
    {
        $metrics = new InMemoryMetrics();
        $metrics->increment('requests_total', 1.0, ['method' => 'GET']);

        $text = (new PrometheusExporter())->export($metrics);

        self::assertStringContainsString('requests_total{method="GET"} 1', $text);
    }

    public function test_a_fractional_value_is_not_truncated(): void
    {
        $metrics = new InMemoryMetrics();
        $metrics->gauge('cpu_load', 0.25);

        $text = (new PrometheusExporter())->export($metrics);

        self::assertStringContainsString('cpu_load 0.25', $text);
    }

    public function test_the_type_comment_is_emitted_only_once_per_metric_name(): void
    {
        $metrics = new InMemoryMetrics();
        $metrics->increment('requests_total', 1.0, ['method' => 'GET']);
        $metrics->increment('requests_total', 1.0, ['method' => 'POST']);

        $text = (new PrometheusExporter())->export($metrics);

        self::assertSame(1, substr_count($text, '# TYPE requests_total'));
    }

    public function test_an_empty_registry_exports_an_empty_string(): void
    {
        self::assertSame('', (new PrometheusExporter())->export(new InMemoryMetrics()));
    }
}
