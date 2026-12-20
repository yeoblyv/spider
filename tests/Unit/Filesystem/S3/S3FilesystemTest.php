<?php

declare(strict_types=1);

namespace Tests\Unit\Filesystem\S3;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Filesystem\Http\HttpResponse;
use Spider\Filesystem\S3\S3Filesystem;
use Spider\Filesystem\S3\SigV4Signer;
use Spider\Filesystem\WriteOptions;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Filesystem\SpyHttpClient;

final class S3FilesystemTest extends TestCase
{
    private function signer(): SigV4Signer
    {
        return new SigV4Signer('AKIAIOSFODNN7EXAMPLE', 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY', 'us-east-1');
    }

    public function test_write_sends_a_signed_put_with_the_body(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->write('photo.jpg', 'binary-data');

        $request = $http->requests()[0];
        self::assertSame('PUT', $request['method']);
        self::assertSame('https://s3.example.com/my-bucket/photo.jpg', $request['url']);
        self::assertSame('binary-data', $request['body']);
        self::assertArrayHasKey('authorization', $request['headers']);
    }

    public function test_a_typed_write_sends_and_signs_its_content_type_and_length(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');
        $png = "\x89PNG\r\n\x1a\n";

        $fs->write('img/photo.png', $png, new WriteOptions('image/png'));

        $headers = $http->requests()[0]['headers'];
        self::assertSame('image/png', $headers['content-type']);
        self::assertSame((string)strlen($png), $headers['content-length']);
        self::assertArrayNotHasKey('cache-control', $headers);
        self::assertSame(['content-length', 'content-type', 'host', 'x-amz-content-sha256', 'x-amz-date'], self::signedHeaders($headers));
    }

    public function test_an_untyped_write_is_sent_as_octet_stream(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->write('blob', 'binary-data');

        $headers = $http->requests()[0]['headers'];
        self::assertSame('application/octet-stream', $headers['content-type']);
        self::assertSame('11', $headers['content-length']);
    }

    public function test_an_empty_write_sends_a_zero_content_length(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->write('empty.txt', '');

        $headers = $http->requests()[0]['headers'];
        self::assertSame('0', $headers['content-length']);
        self::assertSame('application/octet-stream', $headers['content-type']);
        self::assertContains('content-length', self::signedHeaders($headers));
    }

    public function test_cache_control_is_sent_and_signed(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->write('app.css', 'body{}', new WriteOptions('text/css', 'public, max-age=31536000, immutable'));

        $headers = $http->requests()[0]['headers'];
        self::assertSame('public, max-age=31536000, immutable', $headers['cache-control']);
        self::assertContains('cache-control', self::signedHeaders($headers));
    }

    public function test_reads_send_no_content_headers(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], 'x')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->read('photo.jpg');

        self::assertSame(['host', 'x-amz-content-sha256', 'x-amz-date'], self::signedHeaders($http->requests()[0]['headers']));
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private static function signedHeaders(array $headers): array
    {
        self::assertMatchesRegularExpression('/SignedHeaders=([a-z0-9;-]+),/', $headers['authorization']);
        preg_match('/SignedHeaders=([a-z0-9;-]+),/', $headers['authorization'], $match);

        return explode(';', $match[1]);
    }

    public function test_requests_are_dated_in_utc_whatever_the_clock_timezone(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $clock = new FixedClock(new \DateTimeImmutable('2026-12-19T14:00:00+02:00'));
        $fs = new S3Filesystem($http, $this->signer(), $clock, 'https://s3.example.com', 'my-bucket');

        $fs->write('photo.jpg', 'binary-data');

        self::assertSame('20261219T120000Z', $http->requests()[0]['headers']['x-amz-date']);
    }

    public function test_write_with_a_non_2xx_response_throws(): void
    {
        $http = new SpyHttpClient([new HttpResponse(403, [], 'Access Denied')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $this->expectException(\RuntimeException::class);

        $fs->write('photo.jpg', 'binary-data');
    }

    public function test_read_returns_the_response_body(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], 'binary-data')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        self::assertSame('binary-data', $fs->read('photo.jpg'));
        self::assertSame('GET', $http->requests()[0]['method']);
    }

    public function test_read_throws_on_a_missing_object(): void
    {
        $http = new SpyHttpClient([new HttpResponse(404, [], 'Not Found')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $this->expectException(\RuntimeException::class);

        $fs->read('missing.jpg');
    }

    public function test_exists_is_true_for_a_2xx_head_response(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        self::assertTrue($fs->exists('photo.jpg'));
        self::assertSame('HEAD', $http->requests()[0]['method']);
    }

    public function test_exists_is_false_for_a_404_head_response(): void
    {
        $http = new SpyHttpClient([new HttpResponse(404, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        self::assertFalse($fs->exists('missing.jpg'));
    }

    /** @return iterable<string, array{int}> */
    public static function errorStatuses(): iterable
    {
        yield 'forbidden' => [403];
        yield 'server error' => [500];
    }

    #[DataProvider('errorStatuses')]
    public function test_exists_throws_when_the_head_request_fails(int $status): void
    {
        $http = new SpyHttpClient([new HttpResponse($status, [], 'Error')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("HTTP {$status}");

        $fs->exists('photo.jpg');
    }

    public function test_delete_accepts_a_204_response(): void
    {
        $http = new SpyHttpClient([new HttpResponse(204, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->delete('photo.jpg');

        self::assertSame('DELETE', $http->requests()[0]['method']);
    }

    public function test_delete_with_an_error_response_throws(): void
    {
        $http = new SpyHttpClient([new HttpResponse(500, [], 'Internal Error')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $this->expectException(\RuntimeException::class);

        $fs->delete('photo.jpg');
    }

    public function test_a_key_with_special_characters_is_uri_encoded(): void
    {
        $http = new SpyHttpClient([new HttpResponse(200, [], '')]);
        $fs = new S3Filesystem($http, $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        $fs->write('a photo (final).jpg', 'x');

        self::assertSame('https://s3.example.com/my-bucket/a%20photo%20%28final%29.jpg', $http->requests()[0]['url']);
    }

    public function test_url_defaults_to_the_endpoint_and_bucket(): void
    {
        $fs = new S3Filesystem(new SpyHttpClient([]), $this->signer(), new FixedClock(), 'https://s3.example.com', 'my-bucket');

        self::assertSame('https://s3.example.com/my-bucket/photo.jpg', $fs->url('photo.jpg'));
    }

    public function test_url_uses_the_public_base_url_when_configured(): void
    {
        $fs = new S3Filesystem(
            new SpyHttpClient([]),
            $this->signer(),
            new FixedClock(),
            'https://s3.example.com',
            'my-bucket',
            'https://cdn.example.com'
        );

        self::assertSame('https://cdn.example.com/photo.jpg', $fs->url('photo.jpg'));
    }
}
