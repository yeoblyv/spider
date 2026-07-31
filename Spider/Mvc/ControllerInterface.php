<?php

declare(strict_types=1);

namespace Spider\Mvc;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;

interface ControllerInterface
{
    /**
     * Inject the request context before an action runs. Called by the Dispatcher.
     *
     * @param array<string, string|null> $routeParams
     */
    public function __init(RequestInterface $req, ResponseInterface $res, View $view, array $routeParams = []): void;
}
