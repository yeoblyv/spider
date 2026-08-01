<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Metrics;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Metrics\InMemoryMetrics;
use Spider\Observability\Metrics\MetricType;

final class InMemoryMetricsTest extends TestCase
{
    public function test_increment_accumulates(): void
    {
        $metrics = new InMemoryMetrics();

        $metrics->increment('requests_total');
        $metrics->increment('requests_total', 2.0);

        $sample = $metrics->samples()[0];
        self::assertSame('requests_total', $sample->name);
        self::assertSame(MetricType::Counter, $sample->type);
        self::assertSame(3.0, $sample->value);
    }

    public function test_different_labels_are_tracked_independently(): void
    {
        $metrics = new InMemoryMetrics();

        $metrics->increment('requests_total', 1.0, ['method' => 'GET']);
        $metrics->increment('requests_total', 1.0, ['method' => 'POST']);
        $metrics->increment('requests_total', 1.0, ['method' => 'GET']);

        $byLabel = [];
        foreach ($metrics->samples() as $sample) {
            $byLabel[$sample->labels['method']] = $sample->value;
        }

        self::assertSame(2.0, $byLabel['GET']);
        self::assertSame(1.0, $byLabel['POST']);
    }

    public function test_gauge_replaces_rather_than_accumulates(): void
    {
        $metrics = new InMemoryMetrics();

        $metrics->gauge('queue_depth', 5.0);
        $metrics->gauge('queue_depth', 2.0);

        self::assertSame(2.0, $metrics->samples()[0]->value);
    }

    public function test_observe_produces_sum_and_count_samples(): void
    {
        $metrics = new InMemoryMetrics();

        $metrics->observe('request_duration_seconds', 0.1);
        $metrics->observe('request_duration_seconds', 0.3);

        $byName = [];
        foreach ($metrics->samples() as $sample) {
            $byName[$sample->name] = $sample->value;
        }

        self::assertEqualsWithDelta(0.4, $byName['request_duration_seconds_sum'], 0.0001);
        self::assertSame(2.0, $byName['request_duration_seconds_count']);
    }
}
