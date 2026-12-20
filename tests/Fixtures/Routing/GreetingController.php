<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

use Psr\Http\Message\ResponseInterface;
use Spider\Mvc\AbstractController;

/** Renders a template so tests can check which views directory the dispatcher used. */
final class GreetingController extends AbstractController
{
    public function show(): ResponseInterface
    {
        return $this->render('greeting', ['name' => $this->params['name'] ?? 'nobody']);
    }
}
