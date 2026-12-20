<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

use Psr\Log\LoggerInterface;

/**
 * POSTs each span as an OTLP/HTTP JSON export request directly to a
 * collector endpoint — the wire format a real OpenTelemetry collector
 * accepts, built here without depending on the OpenTelemetry SDK (a
 * deliberate choice: the SDK pulls in many sub-packages and protobuf/gRPC
 * for its other exporters, weight this framework's dependency footprint
 * doesn't need for wire-format interop alone).
 *
 * Never throws: a collector being unreachable is a reason to log a
 * warning, not to fail the request that happened to be traced.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @see https://github.com/open-telemetry/opentelemetry-specification/blob/main/specification/protocol/otlp.md
 */
final class OtlpHttpSpanExporter implements SpanExporterInterface
{
    public function __construct(
        private readonly string $endpoint,
        private readonly string $serviceName = 'spider',
        private readonly ?LoggerInterface $log = null,
        private readonly int $timeoutSeconds = 2,
    ) {
    }

    public function export(Span $span): void
    {
        try {
            $this->send($this->toOtlpJson($span));
        } catch (\Throwable $e) {
            $this->log?->warning('Span export failed: {msg}', ['msg' => $e->getMessage()]);
        }
    }

    private function send(string $json): void
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $json,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
        ]);

        if (@file_get_contents($this->endpoint, false, $context) === false) {
            throw new \RuntimeException("Failed to reach OTLP endpoint: \"{$this->endpoint}\".");
        }
    }

    private function toOtlpJson(Span $span): string
    {
        $attributes = [];
        foreach ($span->attributes() as $key => $value) {
            $attributes[] = ['key' => $key, 'value' => $this->attributeValue($value)];
        }

        $endedAt = $span->endedAt();

        $body = [
            'resourceSpans' => [[
                'resource' => [
                    'attributes' => [['key' => 'service.name', 'value' => ['stringValue' => $this->serviceName]]],
                ],
                'scopeSpans' => [[
                    'scope' => ['name' => 'spider'],
                    'spans' => [[
                        'traceId' => $span->traceId,
                        'spanId' => $span->spanId,
                        'parentSpanId' => $span->parentSpanId ?? '',
                        'name' => $span->name,
                        'startTimeUnixNano' => $this->unixNano($span->startedAt),
                        'endTimeUnixNano' => $endedAt !== null ? $this->unixNano($endedAt) : null,
                        'attributes' => $attributes,
                    ]],
                ]],
            ]],
        ];

        return json_encode($body, JSON_THROW_ON_ERROR);
    }

    /** @return array{boolValue: bool}|array{intValue: string}|array{doubleValue: float}|array{stringValue: string} */
    private function attributeValue(string|int|float|bool $value): array
    {
        return match (true) {
            is_bool($value) => ['boolValue' => $value],
            is_int($value) => ['intValue' => (string)$value],
            is_float($value) => ['doubleValue' => $value],
            default => ['stringValue' => (string)$value],
        };
    }

    /** Nanosecond precision isn't achievable from a DateTimeImmutable (microsecond resolution at best); zero-padded to OTLP's expected width regardless. */
    private function unixNano(\DateTimeImmutable $when): string
    {
        return (string)((int)$when->format('U') * 1_000_000_000 + (int)$when->format('u') * 1_000);
    }
}
