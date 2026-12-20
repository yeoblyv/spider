<?php

declare(strict_types=1);

namespace Spider\Filesystem\S3;

/**
 * AWS Signature Version 4, hand-rolled with PHP's built-in `hash`/`hash_hmac`
 * (SHA-256/HMAC-SHA256) — no aws-sdk-php dependency, the same "build the
 * primitive" call made for the queue drivers and the SMTP mailer. Signs a
 * single request per call; a pure function of its arguments (no clock or I/O
 * of its own), so a caller supplies $now explicitly for deterministic tests.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 */
final class SigV4Signer
{
    public function __construct(
        private readonly string $accessKeyId,
        #[\SensitiveParameter]
        private readonly string $secretAccessKey,
        private readonly string $region,
        private readonly string $service = 's3',
    ) {
    }

    /**
     * @param array<string, string> $additionalHeaders Extra headers to sign, lower-cased names (host/x-amz-date/x-amz-content-sha256 are added automatically).
     * @param \DateTimeImmutable $now The signing time in any timezone; it is signed as UTC.
     * @return array<string, string> Every header to send, including the computed Authorization header.
     */
    public function sign(
        string $method,
        string $host,
        string $canonicalUri,
        string $canonicalQueryString,
        array $additionalHeaders,
        string $payload,
        \DateTimeImmutable $now,
    ): array {
        // SigV4 dates are UTC; a clock in the server's local zone would
        // produce a date and credential scope the service rejects.
        $now = $now->setTimezone(new \DateTimeZone('UTC'));
        $amzDate = $now->format('Ymd\THis\Z');
        $dateStamp = $now->format('Ymd');
        $payloadHash = hash('sha256', $payload);

        $headers = $additionalHeaders;
        $headers['host'] = $host;
        $headers['x-amz-date'] = $amzDate;
        $headers['x-amz-content-sha256'] = $payloadHash;
        ksort($headers);

        $canonicalHeaders = '';
        foreach ($headers as $name => $value) {
            $canonicalHeaders .= "{$name}:{$value}\n";
        }
        $signedHeaders = implode(';', array_keys($headers));

        $canonicalRequest = implode("\n", [
            $method,
            $canonicalUri,
            $canonicalQueryString,
            $canonicalHeaders,
            $signedHeaders,
            $payloadHash,
        ]);

        $credentialScope = "{$dateStamp}/{$this->region}/{$this->service}/aws4_request";
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $amzDate,
            $credentialScope,
            hash('sha256', $canonicalRequest),
        ]);

        $signature = hash_hmac('sha256', $stringToSign, $this->signingKey($dateStamp));

        $headers['authorization'] = "AWS4-HMAC-SHA256 Credential={$this->accessKeyId}/{$credentialScope}, "
            . "SignedHeaders={$signedHeaders}, Signature={$signature}";

        return $headers;
    }

    private function signingKey(string $dateStamp): string
    {
        $kDate = hash_hmac('sha256', $dateStamp, "AWS4{$this->secretAccessKey}", true);
        $kRegion = hash_hmac('sha256', $this->region, $kDate, true);
        $kService = hash_hmac('sha256', $this->service, $kRegion, true);

        return hash_hmac('sha256', 'aws4_request', $kService, true);
    }
}
