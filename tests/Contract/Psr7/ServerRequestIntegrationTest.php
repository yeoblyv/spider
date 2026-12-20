<?php

declare(strict_types=1);

namespace Tests\Contract\Psr7;

use Http\Psr7Test\ServerRequestIntegrationTest as BaseServerRequestIntegrationTest;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Http\Factory\ServerRequestFactory;

/** Runs the php-http PSR-7 conformance suite against Spider's ServerRequest. */
final class ServerRequestIntegrationTest extends BaseServerRequestIntegrationTest
{
    public function createSubject(): ServerRequestInterface
    {
        return (new ServerRequestFactory())->createServerRequest('GET', '/', $_SERVER);
    }
}
