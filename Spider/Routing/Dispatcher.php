<?php

declare(strict_types=1);

namespace Spider\Routing;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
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

    public function dispatch(Route $route, RequestInterface $request, ResponseInterface $response): void
    {
        switch ($route->getHandlerType()) {
            case HandlerType::SERVER:
            case HandlerType::REDIRECT:
            case HandlerType::CALLBACK:
                $route->dispatch($request, $response);
                return;

            case HandlerType::CONTROLLER:
                $target = $route->getTarget();
                if (strpos($target, '@') === false) {
                    throw new \RuntimeException("Bad controller target: {$target}");
                }
                list($class, $method) = explode('@', $target, 2);
                if (!class_exists($class)) {
                    throw new \RuntimeException("Controller class not found: {$class}");
                }
                $controller = $this->controllerFactory
                    ? call_user_func($this->controllerFactory, $class)
                    : new $class();

                // Only framework controllers receive the request/response/view context.
                if ($controller instanceof ControllerInterface) {
                    $controller->__init($request, $response, new View($this->viewsPath, $this->nonce), $route->getParams());
                }
                if (!method_exists($controller, $method)) {
                    throw new \RuntimeException("Controller method not found: {$class}::{$method}()");
                }
                $controller->{$method}($request, $response, $route->getParams());
                return;

            default:
                throw new \RuntimeException('Unknown handler type');
        }
    }
}
