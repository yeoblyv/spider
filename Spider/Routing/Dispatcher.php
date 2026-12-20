<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Mvc\ControllerInterface;
use Spider\Mvc\View;
use Spider\Security\Csp\Nonce;
use Spider\Security\Csrf\CsrfTokenManager;

/**
 * Invokes the handler bound to a matched route.
 *
 * Controller targets use the "FQCN@method" form. The application supplies the
 * views directory; a controller factory may be injected to build controllers
 * through a container.
 *
 * @since 1.0.0
 */
class Dispatcher implements DispatcherInterface
{
    /** @var callable|null function(string $fqcn): object */
    private $controllerFactory;
    private string $viewsPath;
    private Nonce $nonce;

    /**
     * @param string        $viewsPath         Base directory for view templates, supplied by the application.
     * @param callable|null $controllerFactory function(string $fqcn): object
     * @param Nonce|null    $nonce             CSP nonce shared with the views; a fresh one when omitted.
     *
     * @throws \InvalidArgumentException When $viewsPath is empty.
     *
     * @since 1.0.0
     */
    public function __construct(
        string $viewsPath,
        ?callable $controllerFactory = null,
        ?Nonce $nonce = null,
        private readonly ?CsrfTokenManager $csrf = null,
    ) {
        if ($viewsPath === '') {
            throw new \InvalidArgumentException('Dispatcher requires a views directory.');
        }

        $this->viewsPath = $viewsPath;
        $this->controllerFactory = $controllerFactory;
        $this->nonce = $nonce ?? new Nonce();
    }

    /**
     * Runs the route's handler and returns its response.
     *
     * @throws \RuntimeException When a controller target is malformed, its class or method does not exist,
     *                           or the action does not return a response.
     *
     * @since 1.0.0
     */
    public function dispatch(Route $route, ServerRequestInterface $request): ResponseInterface
    {
        if ($route->getHandlerType() !== HandlerType::CONTROLLER) {
            return $route->dispatch($request);
        }

        $target = $route->getTarget();
        if (strpos($target, '@') === false) {
            throw new \RuntimeException("Bad controller target: {$target}");
        }
        [$class, $method] = explode('@', $target, 2);
        if (!class_exists($class)) {
            throw new \RuntimeException("Controller class not found: {$class}");
        }

        $controller = $this->controllerFactory
            ? call_user_func($this->controllerFactory, $class)
            : new $class();

        // Only framework controllers receive the request/view context.
        if ($controller instanceof ControllerInterface) {
            $controller->__init($request, new View($this->viewsPath, $this->nonce, $this->csrf), $route->getParams());
        }
        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Controller method not found: {$class}::{$method}()");
        }

        $response = $controller->{$method}($request, $route->getParams());
        if (!$response instanceof ResponseInterface) {
            throw new \RuntimeException("Controller action {$class}::{$method}() must return a ResponseInterface.");
        }
        return $response;
    }
}
