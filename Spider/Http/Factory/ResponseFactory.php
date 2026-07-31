<?php

declare(strict_types=1);

namespace Spider\Http\Factory;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Spider\Http\Message\Response;

final class ResponseFactory implements ResponseFactoryInterface
{
    public function createResponse(int $code = 200, string $reasonPhrase = ''): ResponseInterface
    {
        $response = new Response($code);
        return $reasonPhrase !== '' ? $response->withStatus($code, $reasonPhrase) : $response;
    }
}
