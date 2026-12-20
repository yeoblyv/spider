<?php

declare(strict_types=1);

namespace Tests\Contract\Psr7;

use Http\Psr7Test\ResponseIntegrationTest as BaseResponseIntegrationTest;
use Psr\Http\Message\ResponseInterface;
use Spider\Http\Factory\ResponseFactory;

/** Runs the php-http PSR-7 conformance suite against Spider's Response. */
final class ResponseIntegrationTest extends BaseResponseIntegrationTest
{
    public function createSubject(): ResponseInterface
    {
        return (new ResponseFactory())->createResponse();
    }
}
