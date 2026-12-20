<?php

declare(strict_types=1);

namespace Tests\Unit\Filesystem\S3;

use PHPUnit\Framework\TestCase;
use Spider\Filesystem\S3\SigV4Signer;

/**
 * SigV4Signer's expected output below is derived independently in each test
 * — straight from AWS's documented algorithm (canonical request → string to
 * sign → HMAC key derivation chain → signature), using PHP's own hash()/
 * hash_hmac(), not by calling into SigV4Signer itself or copying its code.
 * Agreement between two separately-written implementations of the same
 * documented algorithm is meaningful evidence of correctness.
 */
final class SigV4SignerTest extends TestCase
{
    public function test_a_get_request_is_signed_per_the_documented_algorithm(): void
    {
        $accessKeyId = 'AKIAIOSFODNN7EXAMPLE';
        $secretAccessKey = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';
        $region = 'us-east-1';
        $service = 's3';
        $host = 'examplebucket.s3.amazonaws.com';
        $canonicalUri = '/test.txt';
        $amzDate = '20130524T000000Z';
        $dateStamp = '20130524';
        $payload = '';

        // --- independent expected-value computation ---
        $payloadHash = hash('sha256', $payload);
        $canonicalHeaders = "host:{$host}\nx-amz-content-sha256:{$payloadHash}\nx-amz-date:{$amzDate}\n";
        $signedHeaders = 'host;x-amz-content-sha256;x-amz-date';
        $canonicalRequest = "GET\n{$canonicalUri}\n\n{$canonicalHeaders}\n{$signedHeaders}\n{$payloadHash}";
        $credentialScope = "{$dateStamp}/{$region}/{$service}/aws4_request";
        $stringToSign = "AWS4-HMAC-SHA256\n{$amzDate}\n{$credentialScope}\n" . hash('sha256', $canonicalRequest);

        $kDate = hash_hmac('sha256', $dateStamp, "AWS4{$secretAccessKey}", true);
        $kRegion = hash_hmac('sha256', $region, $kDate, true);
        $kService = hash_hmac('sha256', $service, $kRegion, true);
        $kSigning = hash_hmac('sha256', 'aws4_request', $kService, true);
        $expectedSignature = hash_hmac('sha256', $stringToSign, $kSigning);

        $expectedAuthorization = "AWS4-HMAC-SHA256 Credential={$accessKeyId}/{$credentialScope}, "
            . "SignedHeaders={$signedHeaders}, Signature={$expectedSignature}";
        // --- end independent computation ---

        $signer = new SigV4Signer($accessKeyId, $secretAccessKey, $region, $service);
        $headers = $signer->sign('GET', $host, $canonicalUri, '', [], $payload, new \DateTimeImmutable('2013-05-24T00:00:00+00:00'));

        self::assertSame($expectedAuthorization, $headers['authorization']);
        self::assertSame($host, $headers['host']);
        self::assertSame($amzDate, $headers['x-amz-date']);
        self::assertSame($payloadHash, $headers['x-amz-content-sha256']);
    }

    public function test_the_signature_changes_when_the_payload_changes(): void
    {
        $signer = new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
        $now = new \DateTimeImmutable('2013-05-24T00:00:00+00:00');

        $emptyBody = $signer->sign('PUT', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', $now);
        $withBody = $signer->sign('PUT', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], 'Hello world', $now);

        self::assertNotSame($emptyBody['authorization'], $withBody['authorization']);
        self::assertNotSame($emptyBody['x-amz-content-sha256'], $withBody['x-amz-content-sha256']);
    }

    public function test_the_signature_changes_when_the_secret_key_changes(): void
    {
        $now = new \DateTimeImmutable('2013-05-24T00:00:00+00:00');
        $args = ['GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', $now];

        $signerA = new SigV4Signer('AKID', 'secret-a', 'us-east-1');
        $signerB = new SigV4Signer('AKID', 'secret-b', 'us-east-1');

        self::assertNotSame($signerA->sign(...$args)['authorization'], $signerB->sign(...$args)['authorization']);
    }

    public function test_a_clock_in_another_timezone_is_signed_in_utc(): void
    {
        $signer = new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');

        $headers = $signer->sign('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', new \DateTimeImmutable('2026-12-19T14:00:00+02:00'));

        self::assertSame('20261219T120000Z', $headers['x-amz-date']);
        self::assertStringContainsString('/20261219/us-east-1/s3/aws4_request,', $headers['authorization']);
    }

    public function test_the_scope_date_follows_utc_when_the_local_date_differs(): void
    {
        $signer = new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');

        $local = $signer->sign('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', new \DateTimeImmutable('2026-12-20T01:30:00+02:00'));
        $utc = $signer->sign('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', new \DateTimeImmutable('2026-12-19T23:30:00+00:00'));

        self::assertSame('20261219T233000Z', $local['x-amz-date']);
        self::assertStringContainsString('/20261219/us-east-1/s3/aws4_request,', $local['authorization']);
        self::assertSame($utc, $local);
    }

    public function test_signing_is_deterministic_for_the_same_inputs(): void
    {
        $signer = new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
        $now = new \DateTimeImmutable('2013-05-24T00:00:00+00:00');

        $first = $signer->sign('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', $now);
        $second = $signer->sign('GET', 'examplebucket.s3.amazonaws.com', '/test.txt', '', [], '', $now);

        self::assertSame($first, $second);
    }
}
