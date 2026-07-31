<?php

declare(strict_types=1);

namespace Spider\Mvc;

use Psr\Http\Message\ServerRequestInterface;

interface ControllerInterface
{
    /**
     * Inject the request context before an action runs. Called by the Dispatcher.
     *
     * @param array<string, string|null> $routeParams
     */
    public function __init(ServerRequestInterface $req, View $view, array $routeParams = []): void;
}
