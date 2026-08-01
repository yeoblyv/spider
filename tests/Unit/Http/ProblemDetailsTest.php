<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Spider\Http\ProblemDetails;

final class ProblemDetailsTest extends TestCase
{
    public function test_the_response_carries_the_problem_json_content_type(): void
    {
        $response = (new ProblemDetails(404, 'Not Found'))->toResponse();

        self::assertSame('application/problem+json', $response->getHeaderLine('Content-Type'));
        self::assertSame(404, $response->getStatusCode());
    }

    public function test_the_body_contains_the_base_rfc7807_fields(): void
    {
        $response = (new ProblemDetails(404, 'Not Found', detail: 'No such widget.'))->toResponse();

        $body = json_decode((string)$response->getBody(), true);

        self::assertSame('about:blank', $body['type']);
        self::assertSame('Not Found', $body['title']);
        self::assertSame(404, $body['status']);
        self::assertSame('No such widget.', $body['detail']);
    }

    public function test_detail_and_instance_are_omitted_when_null(): void
    {
        $response = (new ProblemDetails(500, 'Internal Server Error'))->toResponse();

        $body = json_decode((string)$response->getBody(), true);

        self::assertArrayNotHasKey('detail', $body);
        self::assertArrayNotHasKey('instance', $body);
    }

    public function test_a_custom_type_uri_overrides_the_about_blank_default(): void
    {
        $response = (new ProblemDetails(422, 'Unprocessable Entity', type: 'https://example.com/probs/validation'))->toResponse();

        $body = json_decode((string)$response->getBody(), true);

        self::assertSame('https://example.com/probs/validation', $body['type']);
    }

    public function test_extensions_are_merged_into_the_body(): void
    {
        $response = (new ProblemDetails(422, 'Unprocessable Entity', extensions: ['errors' => ['name' => ['required']]]))->toResponse();

        $body = json_decode((string)$response->getBody(), true);

        self::assertSame(['name' => ['required']], $body['errors']);
    }

    public function test_the_response_is_never_cached(): void
    {
        $response = (new ProblemDetails(400, 'Bad Request'))->toResponse();

        self::assertSame('no-store', $response->getHeaderLine('Cache-Control'));
    }
}
