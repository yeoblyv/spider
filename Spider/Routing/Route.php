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
 * A path pattern is literal text with placeholders: "{name}" matches one
 * path segment and "{name:regex}" matches the regex, which may contain
 * braces such as \d{4}. Literal text, including ".", "+" and "(", matches
 * only itself. Captured parameters are rawurldecode()d before being exposed.
 */
class Route
{
    private int $methods;
    private string $path;
    private string $regex;
    /** @var list<string> */
    private array $paramNames;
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

    /**
     * @throws \InvalidArgumentException When the path is not a valid pattern: an
     *     unterminated or empty placeholder, a repeated parameter name, or a
     *     constraint that is not a valid regular expression.
     */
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
        [$this->regex, $this->paramNames] = self::compile($path);
    }

    /** @throws \InvalidArgumentException When the path is not a valid pattern. */
    public static function file(int $methods, string $path, string $file): self
    {
        return new self($methods, $path, HandlerType::SERVER, $file);
    }

    /** @throws \InvalidArgumentException When the path is not a valid pattern. */
    public static function redirect(string $path, string $to, int $status = 302): self
    {
        return new self(HttpMethod::ANY, $path, HandlerType::REDIRECT, $to, $status);
    }

    /** @throws \InvalidArgumentException When the path is not a valid pattern. */
    public static function callback(int $methods, string $path, callable $cb): self
    {
        return new self($methods, $path, HandlerType::CALLBACK, '', 0, $cb);
    }

    /** @throws \InvalidArgumentException When the path is not a valid pattern. */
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

    /**
     * Rebase the route onto a group prefix; called by {@see RouteCollection::group()} only.
     *
     * @throws \InvalidArgumentException When the prefixed path is not a valid pattern.
     */
    public function withPrefix(string $prefix): self
    {
        $path = rtrim($prefix, '/') . '/' . ltrim($this->path, '/');
        [$this->regex, $this->paramNames] = self::compile($path);
        $this->path = $path;
        return $this;
    }

    /**
     * Compile a path pattern into an anchored regex with one named group per
     * placeholder. A "{" that does not start "{name}" or "{name:" is literal.
     *
     * @return array{string, list<string>} The regex and the parameter names in order.
     *
     * @throws \InvalidArgumentException When the pattern is invalid.
     */
    private static function compile(string $path): array
    {
        $regex = '';
        $names = [];
        $literalStart = 0;
        $offset = 0;
        while (($open = strpos($path, '{', $offset)) !== false) {
            if (preg_match('/\{([a-zA-Z_][a-zA-Z0-9_]*)([:}])/A', $path, $m, 0, $open) !== 1) {
                $offset = $open + 1;
                continue;
            }

            $name = $m[1];
            if (in_array($name, $names, true)) {
                throw new \InvalidArgumentException(sprintf('Route path "%s" uses the parameter "%s" more than once.', $path, $name));
            }

            $end = $open + strlen($m[0]);
            $constraint = '[^/]+';
            if ($m[2] === ':') {
                $close = self::closingBrace($path, $end);
                if ($close === null) {
                    throw new \InvalidArgumentException(sprintf('Route path "%s" has an unterminated placeholder "{%s:".', $path, $name));
                }
                if ($close === $end) {
                    throw new \InvalidArgumentException(sprintf('Route path "%s" has an empty constraint for "%s".', $path, $name));
                }
                $constraint = self::escapeDelimiter(substr($path, $end, $close - $end));
                $end = $close + 1;
            }

            $regex .= preg_quote(substr($path, $literalStart, $open - $literalStart), '#')
                . '(?P<' . $name . '>' . $constraint . ')';
            $names[] = $name;
            $literalStart = $offset = $end;
        }

        $regex = '#^' . $regex . preg_quote(substr($path, $literalStart), '#') . '$#u';
        self::assertCompiles($regex, $path);

        return [$regex, $names];
    }

    /**
     * The offset of the "}" that closes a placeholder whose constraint starts
     * at $start, or null. Nested braces count; an escaped character and a
     * brace inside a character class do not.
     */
    private static function closingBrace(string $path, int $start): ?int
    {
        $depth = 0;
        $inClass = false;
        $length = strlen($path);
        for ($i = $start; $i < $length; $i++) {
            $char = $path[$i];
            if ($char === '\\') {
                $i++;
            } elseif ($inClass) {
                $inClass = $char !== ']';
            } elseif ($char === '[') {
                $inClass = true;
                // A "]" right after "[" or "[^" is a member, not the end.
                if (($path[$i + 1] ?? '') === '^') {
                    $i++;
                }
                if (($path[$i + 1] ?? '') === ']') {
                    $i++;
                }
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            }
        }

        return null;
    }

    /** Escape every unescaped "#", the delimiter of the compiled regex. */
    private static function escapeDelimiter(string $constraint): string
    {
        $escaped = '';
        $length = strlen($constraint);
        for ($i = 0; $i < $length; $i++) {
            if ($constraint[$i] === '\\') {
                $escaped .= substr($constraint, $i, 2);
                $i++;
            } else {
                $escaped .= $constraint[$i] === '#' ? '\\#' : $constraint[$i];
            }
        }

        return $escaped;
    }

    /** @throws \InvalidArgumentException When PCRE cannot compile the regex. */
    private static function assertCompiles(string $regex, string $path): void
    {
        $warning = '';
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });
        try {
            $result = preg_match($regex, '');
        } finally {
            restore_error_handler();
        }

        if ($result === false) {
            $reason = $warning !== '' ? preg_replace('/^preg_match\(\): /', '', $warning) : preg_last_error_msg();
            throw new \InvalidArgumentException(sprintf('Route path "%s" is not a valid pattern: %s', $path, $reason));
        }
    }

    /**
     * Whether the route allows the upper-case method and its pattern matches
     * the path; captures the path parameters on a match. HEAD matches only a
     * route with the HEAD flag; {@see Router::match()} falls back to GET.
     */
    public function matches(string $method, string $uri): bool
    {
        if (($this->methods & HttpMethod::fromName($method)) === 0) {
            return false;
        }

        // Invalid UTF-8 in $uri makes preg_match() return false: no match.
        if (preg_match($this->regex, $uri, $m, PREG_UNMATCHED_AS_NULL) !== 1) {
            return false;
        }

        $this->params = [];
        foreach ($this->paramNames as $name) {
            $value = $m[$name] ?? null;
            $this->params[$name] = $value === null ? null : rawurldecode($value);
        }

        return true;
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
        return preg_match($this->regex, $uri) === 1;
    }

    /** @return string[] e.g. ['GET','POST'] */
    public function getHttpMethods(): array
    {
        return HttpMethod::names($this->methods);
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
