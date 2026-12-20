<?php

declare(strict_types=1);

namespace Spider\Observability\Tracing;

/**
 * A W3C Trace Context (`traceparent` header) value — the wire format
 * OpenTelemetry itself uses for propagation. Spider generates/parses this
 * directly rather than depending on the OpenTelemetry SDK, so a downstream
 * service (or Spider itself, called from one) interoperates with any real
 * OTel-instrumented system without that dependency.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @see https://www.w3.org/TR/trace-context/
 */
final readonly class TraceContext
{
    private const HEADER_PATTERN = '/^00-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})$/';

    public function __construct(
        public string $traceId,
        public string $spanId,
        public bool $sampled,
    ) {
    }

    /** Starts a brand-new trace — no incoming traceparent to continue. */
    public static function generate(): self
    {
        return new self(bin2hex(random_bytes(16)), bin2hex(random_bytes(8)), true);
    }

    /** @return self|null Null when $header is absent, malformed, or carries the reserved all-zero trace/span id. */
    public static function parse(?string $header): ?self
    {
        if ($header === null || preg_match(self::HEADER_PATTERN, $header, $m) !== 1) {
            return null;
        }

        [, $traceId, $spanId, $flags] = $m;
        if ($traceId === str_repeat('0', 32) || $spanId === str_repeat('0', 16)) {
            return null;
        }

        return new self($traceId, $spanId, (hexdec($flags) & 0x01) === 1);
    }

    public function toHeader(): string
    {
        return sprintf('00-%s-%s-%s', $this->traceId, $this->spanId, $this->sampled ? '01' : '00');
    }

    /** A new child span within the same trace, e.g. for a span nested inside the request's root span. */
    public function child(): self
    {
        return new self($this->traceId, bin2hex(random_bytes(8)), $this->sampled);
    }
}
