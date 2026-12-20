<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Spider\Http\HttpMethod;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;

/**
 * A single route: HTTP methods, path pattern, handler type and target.
 *
 * Path placeholders support {name} and {name:regex}; captured parameters are
 * rawurldecode()d before being exposed.
 */
class Route
{
    private int $methods;
    private string $path;
    private string $regex;
    /** @var string[] */
    private array $paramNames = [];
    private int $handlerType;
    /** File path, URL, or "FQCN@method" depending on handler type. */
    private string $target;
    private int $status;
    /** @var callable|null */
    private $callback;
    /** @var array<string, string|null> */
    private array $params = [];
    /** @var MiddlewareInterface[] */
    private array $middleware = [];

    public function __construct(
        int $methods,
        string $path,
        int $handlerType,
        string $target = '',
        int $status = 0,
        ?callable $callback = null
    ) {
        $this->methods     = $methods;
        $this->path        = $path;
        $this->handlerType = $handlerType;
        $this->target      = $target;
        $this->status      = $status;
        $this->callback    = $callback;
        $this->compilePath();
    }

    public static function file(int $methods, string $path, string $file): self
    {
        return new self($methods, $path, HandlerType::SERVER, $file);
    }
    public static function redirect(string $path, string $to, int $status = 302): self
    {
        return new self(HttpMethod::ANY, $path, HandlerType::REDIRECT, $to, $status);
    }
    public static function callback(int $methods, string $path, callable $cb): self
    {
        return new self($methods, $path, HandlerType::CALLBACK, '', 0, $cb);
    }
    public static function controller(int $methods, string $path, string $class, string $method): self
    {
        return new self($methods, $path, HandlerType::CONTROLLER, $class . '@' . $method);
    }

    /** Attach middleware that runs only around this route, innermost around the final handler. */
    public function middleware(MiddlewareInterface ...$middleware): self
    {
        array_push($this->middleware, ...$middleware);
        return $this;
    }

    /** @return MiddlewareInterface[] */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /** Rebase the route onto a group prefix; called by {@see RouteCollection::group()} only. */
    public function withPrefix(string $prefix): self
    {
        $this->path = rtrim($prefix, '/') . '/' . ltrim($this->path, '/');
        $this->compilePath();
        return $this;
    }

    private function compilePath(): void
    {
        $this->paramNames = [];
        $pattern = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            function ($m) {
                $name = $m[1];
                $re   = isset($m[2]) ? $m[2] : '[^\/]+';
                $this->paramNames[] = $name;
                return '(' . $re . ')';
            },
            $this->path
        );
        $this->regex = '#^' . $pattern . '$#u';
    }

    public function matches(string $method, string $uri): bool
    {
        $map = [
            'GET'    => HttpMethod::GET,
            'POST'   => HttpMethod::POST,
            'PUT'    => HttpMethod::PUT,
            'DELETE' => HttpMethod::DELETE,
            'PATCH'  => HttpMethod::PATCH,
        ];
        $methodConst = $map[$method] ?? 0;
        if (!($this->methods & $methodConst)) {
            return false;
        }

        if (preg_match($this->regex, $uri, $m)) {
            array_shift($m);
            $this->params = [];
            foreach ($this->paramNames as $i => $name) {
                $this->params[$name] = isset($m[$i]) ? rawurldecode($m[$i]) : null;
            }
            return true;
        }
        return false;
    }

    /** The fully resolved path pattern, including any group prefix already applied via {@see withPrefix()}. */
    public function getPath(): string
    {
        return $this->path;
    }

    /** @return array<string, string|null> */
    public function getParams(): array
    {
        return $this->params;
    }
    public function getHandlerType(): int
    {
        return $this->handlerType;
    }
    public function getTarget(): string
    {
        return $this->target;
    }
    public function getStatus(): int
    {
        return $this->status;
    }
    /** @return callable|null */
    public function getCallback()
    {
        return $this->callback;
    }

    public function matchesPath(string $uri): bool
    {
        return (bool)preg_match($this->regex, $uri);
    }

    /** @return string[] e.g. ['GET','POST'] */
    public function getHttpMethods(): array
    {
        $map = [
            'GET'    => HttpMethod::GET,
            'POST'   => HttpMethod::POST,
            'PUT'    => HttpMethod::PUT,
            'DELETE' => HttpMethod::DELETE,
            'PATCH'  => HttpMethod::PATCH,
        ];
        $out = [];
        foreach ($map as $name => $bit) {
            if (($this->methods & $bit) !== 0) {
                $out[] = $name;
            }
        }
        return $out;
    }

    /**
     * Self-dispatch for non-controller handler types. CONTROLLER routes are
     * handled by {@see Dispatcher} and intentionally throw here.
     */
    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        switch ($this->handlerType) {
            case HandlerType::SERVER:
                return $this->renderFile($this->target);
            case HandlerType::REDIRECT:
                return (new Response($this->status > 0 ? $this->status : 302))
                    ->withHeader('Location', $this->target);
            case HandlerType::CALLBACK:
                if ($this->callback === null) {
                    throw new \RuntimeException('CALLBACK route has no callback.');
                }
                return ($this->callback)($request, $this->params);
            case HandlerType::CONTROLLER:
                throw new \RuntimeException('CONTROLLER handled by Dispatcher');
            default:
                throw new \RuntimeException('Unknown handler type');
        }
    }

    private function renderFile(string $file): ResponseInterface
    {
        if (!is_readable($file)) {
            throw new \RuntimeException("Template not found: {$file}");
        }

        $level = ob_get_level();
        ob_start();
        try {
            include $file;
            $html = (string)ob_get_clean();
        } catch (\Throwable $e) {
            // Discard the partial page and any buffer the file left open.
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
