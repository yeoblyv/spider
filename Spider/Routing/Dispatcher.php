<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Mvc\ControllerInterface;
use Spider\Mvc\View;
use Spider\Security\Csp\Nonce;

/**
 * Invokes the handler bound to a matched route.
 *
 * Controller targets use the "FQCN@method" form. A container is optional: a
 * controller factory and views path may be injected instead.
 */
class Dispatcher implements DispatcherInterface
{
    /** @var callable|null function(string $fqcn): object */
    private $controllerFactory;
    private string $viewsPath;
    private Nonce $nonce;

    /**
     * @param callable|null $controllerFactory function(string $fqcn): object
     * @param string|null   $viewsPath         Base directory for view templates.
     */
    public function __construct($controllerFactory = null, ?string $viewsPath = null, ?Nonce $nonce = null)
    {
        $this->controllerFactory = is_callable($controllerFactory) ? $controllerFactory : null;
        $this->viewsPath = $viewsPath ?: dirname(__DIR__, 2) . '/Private/App/Views';
        $this->nonce = $nonce ?? new Nonce();
    }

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
            $controller->__init($request, new View($this->viewsPath, $this->nonce), $route->getParams());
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
