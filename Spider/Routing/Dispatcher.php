<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;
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
    public function dispatch(RouteMatch $match, ServerRequestInterface $request): ResponseInterface
    {
        $route = $match->getRoute();
        $params = $match->getParams();

        return match ($route->getHandlerType()) {
            HandlerType::File => self::renderFile($route->getTarget(), $request, $params),
            HandlerType::Redirect => (new Response($route->getStatus() > 0 ? $route->getStatus() : 302))
                ->withHeader('Location', $route->getTarget()),
            HandlerType::Callback => self::callCallback($route, $request, $params),
            HandlerType::Controller => $this->dispatchController($route, $request, $params),
        };
    }

    /** @param array<string, string|null> $params */
    private static function callCallback(Route $route, ServerRequestInterface $request, array $params): ResponseInterface
    {
        $callback = $route->getCallback();
        if ($callback === null) {
            throw new \RuntimeException('CALLBACK route has no callback.');
        }

        return $callback($request, $params);
    }

    /** @param array<string, string|null> $params */
    private function dispatchController(Route $route, ServerRequestInterface $request, array $params): ResponseInterface
    {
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
            $controller->__init($request, new View($this->viewsPath, $this->nonce, $this->csrf), $params);
        }
        if (!method_exists($controller, $method)) {
            throw new \RuntimeException("Controller method not found: {$class}::{$method}()");
        }

        $response = $controller->{$method}($request, $params);
        if (!$response instanceof ResponseInterface) {
            throw new \RuntimeException("Controller action {$class}::{$method}() must return a ResponseInterface.");
        }
        return $response;
    }

    /** @param array<string, string|null> $params */
    private static function renderFile(string $file, ServerRequestInterface $request, array $params): ResponseInterface
    {
        if (!is_readable($file)) {
            throw new \RuntimeException("Template not found: {$file}");
        }

        $level = ob_get_level();
        ob_start();
        try {
            (static function (ServerRequestInterface $request, array $params, string $__template): void {
                include $__template;
            })($request, $params, $file);
            $html = (string)ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }

        return (new Response())
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody(Stream::fromString($html));
    }
}
