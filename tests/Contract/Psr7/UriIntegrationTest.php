<?php

declare(strict_types=1);

namespace Tests\Contract\Psr7;

use Http\Psr7Test\UriIntegrationTest as BaseUriIntegrationTest;
use Psr\Http\Message\UriInterface;
use Spider\Http\Factory\UriFactory;

/** Runs the php-http PSR-7 conformance suite against Spider's Uri. */
final class UriIntegrationTest extends BaseUriIntegrationTest
{
    public function createUri($uri): UriInterface
    {
        return (new UriFactory())->createUri($uri);
    }
}
